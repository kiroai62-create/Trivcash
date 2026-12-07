<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogger;
use App\Services\Security\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function show(Request $request, TotpService $totp): View
    {
        $user = $request->user();
        $sessions = DB::table('sessions')->where('user_id', $user->id)->orderByDesc('last_activity')->limit(20)->get()
            ->map(fn ($s) => [
                'current' => $s->id === $request->session()->getId(),
                'agent' => self::describeAgent((string) $s->user_agent),
                'ip' => $s->ip_address ? preg_replace('/\.\d+$/', '.•••', $s->ip_address) : null,
                'last_active' => Carbon::createFromTimestamp($s->last_activity),
            ]);

        $pendingSecret = $request->session()->get('mfa.pending_secret');

        return view('app.settings.security', [
            'user' => $user,
            'sessions' => $sessions,
            'tokens' => $user->tokens()->latest()->get(['id', 'name', 'last_used_at', 'created_at', 'expires_at']),
            'pendingQr' => $pendingSecret ? $totp->qrSvg('TrivCash', $user->email, $pendingSecret) : null,
            'pendingSecret' => $pendingSecret,
            'recoveryCodes' => $request->session()->pull('mfa.recovery_codes'),
        ]);
    }

    public function updatePassword(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ]);
        $user = $request->user();
        $user->forceFill(['password' => $data['password']])->save();
        Auth::guard('web')->logoutOtherDevices($data['password']);
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        $user->tokens()->delete();
        $request->session()->regenerate();
        $audit->log('auth.password_changed', $user, [], $user);

        return back()->with('success', 'Password changed. You were signed out on all other devices and the mobile app.');
    }

    public function logoutOthers(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password:web']]);
        $user = $request->user();
        Auth::guard('web')->logoutOtherDevices($request->input('password'));
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        $user->tokens()->delete();
        $audit->log('auth.logout_all', $user, [], $user);

        return back()->with('success', 'Signed out of all other sessions and devices.');
    }

    public function revokeToken(Request $request, string $tokenId, AuditLogger $audit): RedirectResponse
    {
        $deleted = $request->user()->tokens()->whereKey((int) $tokenId)->delete();
        abort_if($deleted === 0, 404);
        $audit->log('auth.token_revoked', $request->user(), ['token_id' => (int) $tokenId], $request->user());

        return back()->with('success', 'Device signed out.');
    }

    public function startMfa(Request $request, TotpService $totp): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password:web']]);
        abort_if($request->user()->hasMfaEnabled(), 422, 'Two-step verification is already on.');
        $request->session()->put('mfa.pending_secret', $totp->generateSecret());

        return redirect()->route('app.settings.security')->withFragment('mfa');
    }

    public function confirmMfa(Request $request, TotpService $totp, AuditLogger $audit): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:10']]);
        $secret = $request->session()->get('mfa.pending_secret');
        if (! $secret) {
            return redirect()->route('app.settings.security');
        }
        $user = $request->user();
        if (! $totp->verify($secret, $request->input('code'), 'user:'.$user->id)) {
            throw ValidationException::withMessages(['code' => 'That code is not valid. Check the time on your phone and try again.']);
        }
        $codes = $totp->generateRecoveryCodes();
        $user->forceFill(['mfa_secret' => $secret, 'mfa_recovery_codes' => $codes['hashed'], 'mfa_enabled_at' => now()])->save();
        $request->session()->forget('mfa.pending_secret');
        $request->session()->flash('mfa.recovery_codes', $codes['plain']);
        $audit->log('auth.mfa_enabled', $user, [], $user);

        return redirect()->route('app.settings.security')->with('success', 'Two-step verification is on. Save your recovery codes now.')->withFragment('mfa');
    }

    public function disableMfa(Request $request, TotpService $totp, AuditLogger $audit): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password:web'], 'code' => ['required', 'string', 'max:10']]);
        $user = $request->user();
        if (! $user->hasMfaEnabled() || ! $totp->verify($user->mfa_secret, $request->input('code'), 'user:'.$user->id)) {
            throw ValidationException::withMessages(['code' => 'That code is not valid.']);
        }
        $user->forceFill(['mfa_secret' => null, 'mfa_recovery_codes' => null, 'mfa_enabled_at' => null])->save();
        $audit->log('auth.mfa_disabled', $user, [], $user);

        return back()->with('success', 'Two-step verification is off.');
    }

    public static function describeAgent(string $ua): string
    {
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge', str_contains($ua, 'Chrome/') => 'Chrome', str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') => 'Safari', str_contains($ua, 'Dart/') => 'TrivCash app', default => 'Browser',
        };
        $os = match (true) {
            str_contains($ua, 'Android') => 'Android', str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows', str_contains($ua, 'Mac OS') => 'macOS', str_contains($ua, 'Linux') => 'Linux', default => 'Unknown device',
        };

        return "{$browser} on {$os}";
    }
}
