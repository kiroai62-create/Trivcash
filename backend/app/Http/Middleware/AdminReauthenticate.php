<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sensitive admin actions require password + TOTP confirmation within the last few minutes. */
class AdminReauthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        $at = (int) $request->session()->get('admin_reauth_at', 0);
        if (time() - $at > (int) config('trivcash.admin.reauth_minutes') * 60) {
            if ($request->isMethod('GET')) {
                $request->session()->put('url.intended', $request->fullUrl());
            } else {
                $request->session()->put('url.intended', url()->previous());
            }

            return redirect()->route('admin.reauth')->with('status', 'Please confirm your identity to continue.');
        }

        return $next($request);
    }
}
