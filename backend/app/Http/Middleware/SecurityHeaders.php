<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Strict security headers. The CSP uses a per-request nonce; the app has no
 * inline scripts, inline event handlers or third-party script origins.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        $devServer = '';
        $hotFile = public_path('hot');
        if (! app()->isProduction() && is_file($hotFile)) {
            $origin = rtrim(trim((string) file_get_contents($hotFile)), '/');
            $ws = preg_replace('#^http#', 'ws', $origin);
            $devServer = " {$origin} {$ws}";
        }

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'".$devServer,
            "style-src 'self' 'nonce-{$nonce}'".$devServer,
            "img-src 'self' data:",
            "font-src 'self'",
            "connect-src 'self'".$devServer,
            "form-action 'self'".($this->formTargets()),
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "object-src 'none'",
        ]);

        $headers = [
            'Content-Security-Policy' => $csp,
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ];
        if ($request->isSecure() && app()->isProduction()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }
        foreach ($headers as $key => $value) {
            if (! $response->headers->has($key)) {
                $response->headers->set($key, $value);
            }
        }
        $response->headers->remove('X-Powered-By');

        // Authenticated pages must never be stored by shared caches.
        if ($request->user() || $request->user('admin')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    private function formTargets(): string
    {
        // Hosted checkout pages are reached by redirect, not form posts, so no extra origins are needed.
        return '';
    }
}
