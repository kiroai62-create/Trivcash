<?php

namespace App\Http\Middleware;

use App\Admin\ResourceRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Requires recent re-authentication for deletes, and for any change to resources flagged 'reauth' (plans, entitlements). */
class AdminReauthForResource
{
    public function handle(Request $request, Closure $next): Response
    {
        $resource = ResourceRegistry::get((string) $request->route('resource'));
        if ($request->isMethod('DELETE') || ! empty($resource['reauth'])) {
            return app(AdminReauthenticate::class)->handle($request, $next);
        }

        return $next($request);
    }
}
