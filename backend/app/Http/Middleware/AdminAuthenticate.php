<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin panel gate:
 *  1. optional IP allowlist
 *  2. authenticated on the "admin" guard and active
 *  3. idle timeout
 *  4. MFA enrolled and passed for this session (except on the MFA screens themselves)
 */
class AdminAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        $allow = config('trivcash.admin.ip_allowlist');
        if ($allow && ! IpUtils::checkIp((string) $request->ip(), $allow)) {
            abort(404);
        }

        /** @var Admin|null $admin */
        $admin = Auth::guard('admin')->user();
        if (! $admin || ! $admin->isActive()) {
            if ($admin) {
                $this->logout($request);
            }

            return redirect()->guest(route('admin.login'));
        }

        $last = (int) $request->session()->get('admin_last_activity', 0);
        $idle = (int) config('trivcash.admin.session_idle_minutes') * 60;
        if ($last && time() - $last > $idle) {
            $this->logout($request);

            return redirect()->route('admin.login')->withErrors(['email' => 'You were signed out after a period of inactivity.']);
        }
        $request->session()->put('admin_last_activity', time());

        $onMfaRoute = $request->routeIs('admin.mfa.*');
        if (! $onMfaRoute) {
            if (! $admin->hasMfa()) {
                return redirect()->route('admin.mfa.setup');
            }
            if ($request->session()->get('admin_mfa_passed') !== $admin->id) {
                return redirect()->route('admin.mfa.challenge');
            }
        }

        return $next($request);
    }

    private function logout(Request $request): void
    {
        Auth::guard('admin')->logout();
        $request->session()->forget(['admin_mfa_passed', 'admin_last_activity', 'admin_reauth_at']);
        $request->session()->regenerate(true);
    }
}
