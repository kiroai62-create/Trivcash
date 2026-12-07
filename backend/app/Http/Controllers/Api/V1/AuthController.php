<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Privacy\PrivacyService;
use App\Services\Security\TotpService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function register(Request $request, PrivacyService $privacy): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:191', 'unique:users,email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
            'accept_terms' => ['accepted'],
            'device_name' => ['required', 'string', 'max:80'],
        ]);
        $user = DB::transaction(function () use ($data, $privacy) {
            $user = User::create(['name' => $data['name'], 'email' => mb_strtolower($data['email']), 'password' => $data['password']]);
            $user->profile()->create([]);
            $privacy->recordConsent($user, 'terms', true, 'mobile');
            $privacy->recordConsent($user, 'privacy_policy', true, 'mobile');

            return $user;
        });
        event(new Registered($user));
        $this->audit->log('auth.registered', $user, ['channel' => 'mobile'], $user);

        return Present::ok($this->issueToken($user, $data['device_name']), [], 201);
    }

    public function login(Request $request, TotpService $totp): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string', 'max:128'],
            'device_name' => ['required', 'string', 'max:80'],
            'otp' => ['nullable', 'string', 'max:24'],
        ]);
        $user = User::where('email', mb_strtolower($data['email']))->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            $this->audit->log('auth.login_failed', null, ['channel' => 'mobile', 'email_hash' => hash('sha256', mb_strtolower($data['email']))]);
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }
        if ($user->status === User::STATUS_SUSPENDED) {
            return response()->json(['message' => 'This account is suspended. Please contact support.', 'code' => 'account_suspended'], 403);
        }
        if ($user->hasMfaEnabled()) {
            if (empty($data['otp'])) {
                return response()->json(['message' => 'Enter the code from your authenticator app.', 'code' => 'mfa_required'], 422);
            }
            $ok = $totp->verify($user->mfa_secret, $data['otp'], 'user:'.$user->id);
            if (! $ok && ($remaining = $totp->consumeRecoveryCode($user->mfa_recovery_codes, $data['otp'])) !== null) {
                $user->forceFill(['mfa_recovery_codes' => $remaining])->save();
                $ok = true;
            }
            if (! $ok) {
                throw ValidationException::withMessages(['otp' => 'That code is not valid.']);
            }
        }
        $user->forceFill(['last_login_at' => now()])->save();
        $this->audit->log('auth.login', $user, ['channel' => 'mobile'], $user);

        return Present::ok($this->issueToken($user, $data['device_name']));
    }

    public function me(Request $request): JsonResponse
    {
        return Present::ok(Present::user($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();
        $this->audit->log('auth.logout', $request->user(), ['channel' => 'mobile'], $request->user());

        return Present::ok(['logged_out' => true]);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $this->audit->log('auth.logout_all', $user, ['channel' => 'mobile'], $user);

        return Present::ok(['logged_out' => true]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:191']]);
        Password::sendResetLink(['email' => mb_strtolower($request->input('email'))]);

        return Present::ok(['message' => 'If an account exists for that email, we have sent a password reset link.']);
    }

    public function resendVerification(Request $request): JsonResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return Present::ok(['sent' => ! $request->user()->hasVerifiedEmail()]);
    }

    private function issueToken(User $user, string $device): array
    {
        $expires = now()->addDays((int) config('trivcash.api.token_ttl_days'));
        $token = $user->createToken(mb_substr(strip_tags($device), 0, 80), ['app'], $expires);

        return ['token' => $token->plainTextToken, 'token_type' => 'Bearer', 'expires_at' => $expires->toIso8601String(), 'user' => Present::user($user)];
    }
}
