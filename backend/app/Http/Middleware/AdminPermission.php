<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: ->middleware('admin.can:rules.publish') */
class AdminPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $admin = $request->user('admin');
        foreach ($permissions as $permission) {
            if (! $admin || ! $admin->hasPermission($permission)) {
                abort(403, 'You do not have permission to do this.');
            }
        }

        return $next($request);
    }
}
