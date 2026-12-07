<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\Audit\AuditLogger;
use App\Services\Security\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly AuditLogger $audit, private readonly TotpService $totp) {}

    public function showLogin(): View|RedirectResponse
    {
        return Auth::guard('admin')->check() ? redirect()->route('admin.dashboard') : view('admin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:191'], 'password' => ['required', 'string', 'max:128']]);
        $admin = Admin::where('email', mb_strtolower($data['email']))->first();

        // Constant-ish work whether or not the account exists.
        $valid = $admin ? Hash::check($data['password'], $admin->password) : Hash::check($data['password'], '$2y$12$'.str_repeat('a', 53));
        if (! $admin || ! $valid || ! $admin->isActive()) {
            $this->audit->log('admin.login_failed', null, ['email_hash' => hash('sha256', mb_strtolower($data['email']))]);
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        Auth::guard('admin')->login($admin);
        $request->session()->regenerate();
        $request->session()->forget('admin_mfa_passed');
        $request->session()->put('admin_last_activity', time());
        $this->audit->log('admin.password_ok', $admin, [], $admin);

        return redirect()->route($admin->hasMfa() ? 'admin.mfa.challenge' : 'admin.mfa.setup');
    }

    public function showMfaSetup(Request $request): View|RedirectResponse
    {
        $admin = $request->user('admin');
        if ($admin->hasMfa()) {
            return redirect()->route('admin.mfa.challenge');
        }
        $secret = $request->session()->get('admin_mfa_setup_secret') ?? $this->totp->generateSecret();
        $request->session()->put('admin_mfa_setup_secret', $secret);

        return view('admin.auth.mfa-setup', ['qr' => $this->totp->qrSvg('TrivCash Admin', $admin->email, $secret), 'secret' => $secret]);
    }

    public function confirmMfaSetup(Request $request): RedirectResponse|View
    {
        $admin = $request->user('admin');
        $request->validate(['code' => ['required', 'string', 'max:10']]);
        $secret = $request->session()->get('admin_mfa_setup_secret');
        if (! $secret || ! $this->totp->verify($secret, $request->input('code'), 'admin:'.$admin->id)) {
            throw ValidationException::withMessages(['code' => 'That code is not valid.']);
        }
        $codes = $this->totp->generateRecoveryCodes();
        $admin->forceFill(['mfa_secret' => $secret, 'mfa_recovery_codes' => $codes['hashed'], 'mfa_confirmed_at' => now()])->save();
        $request->session()->forget('admin_mfa_setup_secret');
        $request->session()->put('admin_mfa_passed', $admin->id);
        $request->session()->regenerate();
        $this->audit->log('admin.mfa_enrolled', $admin, [], $admin);

        return view('admin.auth.recovery-codes', ['codes' => $codes['plain']]);
    }

    public function showMfaChallenge(Request $request): View|RedirectResponse
    {
        $admin = $request->user('admin');
        if (! $admin->hasMfa()) {
            return redirect()->route('admin.mfa.setup');
        }

        return view('admin.auth.mfa-challenge');
    }

    public function verifyMfa(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        $request->validate(['code' => ['nullable', 'string', 'max:10'], 'recovery_code' => ['nullable', 'string', 'max:24']]);
        $ok = false;
        if ($request->filled('code')) {
            $ok = $this->totp->verify($admin->mfa_secret, $request->input('code'), 'admin:'.$admin->id);
        } elseif ($request->filled('recovery_code')) {
            $remaining = $this->totp->consumeRecoveryCode($admin->mfa_recovery_codes, $request->input('recovery_code'));
            if ($remaining !== null) {
                $admin->forceFill(['mfa_recovery_codes' => $remaining])->save();
                $this->audit->log('admin.recovery_code_used', $admin, ['remaining' => count($remaining)], $admin);
                $ok = true;
            }
        }
        if (! $ok) {
            $this->audit->log('admin.mfa_failed', $admin, [], $admin);
            throw ValidationException::withMessages(['code' => 'That code is not valid.']);
        }
        $request->session()->regenerate();
        $request->session()->put('admin_mfa_passed', $admin->id);
        $request->session()->put('admin_reauth_at', time());
        $admin->forceFill(['last_login_at' => now()])->save();
        $this->audit->log('admin.login', $admin, [], $admin);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function showReauth(): View
    {
        return view('admin.auth.reauth');
    }

    public function reauth(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        $request->validate(['password' => ['required', 'string', 'max:128'], 'code' => ['required', 'string', 'max:10']]);
        if (! Hash::check($request->input('password'), $admin->password) || ! $this->totp->verify($admin->mfa_secret, $request->input('code'), 'admin:'.$admin->id)) {
            $this->audit->log('admin.reauth_failed', $admin, [], $admin);
            throw ValidationException::withMessages(['password' => 'Password or code is not valid.']);
        }
        $request->session()->put('admin_reauth_at', time());
        $this->audit->log('admin.reauth', $admin, [], $admin);

        return redirect()->intended(route('admin.dashboard'))->with('status', 'Identity confirmed. Please repeat the action if it was not completed.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        Auth::guard('admin')->logout();
        $request->session()->forget(['admin_mfa_passed', 'admin_last_activity', 'admin_reauth_at']);
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();
        if ($admin) {
            $this->audit->log('admin.logout', $admin, [], $admin);
        }

        return redirect()->route('admin.login');
    }
}
