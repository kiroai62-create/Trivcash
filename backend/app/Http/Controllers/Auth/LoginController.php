<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:191'],
            'password' => ['required', 'string', 'max:128'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $user = User::where('email', mb_strtolower($data['email']))->first();
        if (! $user || ! Auth::guard('web')->getProvider()->validateCredentials($user, ['password' => $data['password']])) {
            $audit->log('auth.login_failed', null, ['email_hash' => hash('sha256', mb_strtolower($data['email']))]);
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }
        if ($user->status === User::STATUS_SUSPENDED) {
            throw ValidationException::withMessages(['email' => 'This account is suspended. Please contact support.']);
        }

        if ($user->hasMfaEnabled()) {
            $request->session()->regenerate();
            $request->session()->put('login.id', $user->id);
            $request->session()->put('login.remember', (bool) ($data['remember'] ?? false));
            $request->session()->put('login.expires', now()->addMinutes(5)->timestamp);

            return redirect()->route('two-factor.challenge');
        }

        return self::completeLogin($request, $user, (bool) ($data['remember'] ?? false), $audit);
    }

    public static function completeLogin(Request $request, User $user, bool $remember, AuditLogger $audit): RedirectResponse
    {
        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        $audit->log('auth.login', $user, ['channel' => 'web'], $user);

        return redirect()->intended(route('app.dashboard'));
    }

    public function destroy(Request $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        if ($user) {
            $audit->log('auth.logout', $user, ['channel' => 'web'], $user);
        }

        return redirect()->route('home')->with('status', 'You have signed out.');
    }
}
