<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Security\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (! $this->pendingUser($request)) {
            return redirect()->route('login');
        }

        return view('auth.two-factor');
    }

    public function store(Request $request, TotpService $totp, AuditLogger $audit): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Your sign-in session expired. Please sign in again.']);
        }
        $data = $request->validate(['code' => ['nullable', 'string', 'max:12'], 'recovery_code' => ['nullable', 'string', 'max:24']]);

        $ok = false;
        if (! empty($data['code'])) {
            $ok = $totp->verify($user->mfa_secret, $data['code'], 'user:'.$user->id);
        } elseif (! empty($data['recovery_code'])) {
            $remaining = $totp->consumeRecoveryCode($user->mfa_recovery_codes, $data['recovery_code']);
            if ($remaining !== null) {
                $user->forceFill(['mfa_recovery_codes' => $remaining])->save();
                $audit->log('auth.recovery_code_used', $user, ['remaining' => count($remaining)], $user);
                $ok = true;
            }
        }
        if (! $ok) {
            $audit->log('auth.mfa_failed', $user, [], $user);
            throw ValidationException::withMessages(['code' => 'That code is not valid. Check the time on your device and try again.']);
        }

        $remember = (bool) $request->session()->pull('login.remember', false);
        $request->session()->forget(['login.id', 'login.expires']);

        return LoginController::completeLogin($request, $user, $remember, $audit);
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('login.id');
        if (! $id || $request->session()->get('login.expires', 0) < now()->timestamp) {
            return null;
        }
        $user = User::find($id);

        return $user?->hasMfaEnabled() ? $user : null;
    }
}
