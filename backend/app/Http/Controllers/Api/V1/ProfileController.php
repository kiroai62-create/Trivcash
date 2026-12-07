<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\App\SettingsController;
use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $u = $request->user()->load('profile');

        return Present::ok(Present::user($u) + ['city' => $u->profile?->city, 'notification_preferences' => $u->profile?->notification_preferences ?? []]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['sometimes', 'required', 'string', 'max:120'], 'city' => ['nullable', 'string', 'max:80']]);
        $user = $request->user();
        if (isset($data['name'])) {
            $user->update(['name' => $data['name']]);
        }
        if (array_key_exists('city', $data)) {
            $user->profile()->updateOrCreate([], ['city' => $data['city']]);
        }

        return $this->show($request);
    }

    public function password(Request $request, AuditLogger $audit): JsonResponse
    {
        $data = $request->validate(['current_password' => ['required', 'string'], 'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()]]);
        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'That password is not correct.']);
        }
        $user->forceFill(['password' => $data['password']])->save();
        $current = $user->currentAccessToken()?->id;
        $user->tokens()->where('id', '!=', $current)->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $audit->log('auth.password_changed', $user, ['channel' => 'mobile'], $user);

        return Present::ok(['changed' => true]);
    }

    public function sessions(Request $request): JsonResponse
    {
        $current = $request->user()->currentAccessToken()?->id;

        return Present::ok($request->user()->tokens()->latest()->get()->map(fn ($t) => [
            'id' => $t->id, 'name' => $t->name, 'current' => $t->id === $current,
            'last_used_at' => Present::date($t->last_used_at), 'created_at' => Present::date($t->created_at), 'expires_at' => Present::date($t->expires_at),
        ]));
    }

    public function revoke(Request $request, string $tokenId): JsonResponse
    {
        abort_unless(ctype_digit($tokenId) && $request->user()->tokens()->whereKey((int) $tokenId)->delete() > 0, 404);

        return Present::ok(['revoked' => true]);
    }

    public function notificationPreferences(Request $request): JsonResponse
    {
        $rules = [];
        foreach (array_keys(SettingsController::NOTIFICATION_KEYS) as $k) {
            $rules[$k] = ['required', 'boolean'];
        }
        $prefs = array_map('boolval', $request->validate($rules)) + ['reminders' => $request->boolean('reminders', true)];
        $request->user()->profile()->updateOrCreate([], ['notification_preferences' => $prefs]);

        return Present::ok($prefs);
    }
}
