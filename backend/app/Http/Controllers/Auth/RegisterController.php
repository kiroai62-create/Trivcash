<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Privacy\PrivacyService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request, PrivacyService $privacy, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:191', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'accept_terms' => ['accepted'],
            'marketing_email' => ['nullable', 'boolean'],
        ], ['accept_terms.accepted' => 'Please accept the Terms and Privacy Policy to create an account.']);

        $user = DB::transaction(function () use ($data, $privacy) {
            $user = User::create([
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'password' => $data['password'],
            ]);
            $user->profile()->create(['notification_preferences' => ['marketing_email' => (bool) ($data['marketing_email'] ?? false)]]);
            $privacy->recordConsent($user, 'terms', true);
            $privacy->recordConsent($user, 'privacy_policy', true);
            $privacy->recordConsent($user, 'marketing_email', (bool) ($data['marketing_email'] ?? false));

            return $user;
        });

        event(new Registered($user));
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $audit->log('auth.registered', $user, ['channel' => 'web'], $user);

        return redirect()->route('verification.notice');
    }
}
