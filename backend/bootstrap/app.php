<?php

use App\Http\Middleware\AdminAuthenticate;
use App\Http\Middleware\AdminPermission;
use App\Http\Middleware\AdminReauthenticate;
use App\Http\Middleware\AdminReauthForResource;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\SecurityHeaders;
use App\Integrations\IntegrationUnavailable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            $admin = Route::middleware('web')->prefix(config('trivcash.admin.path', 'admin'))->name('admin.');
            if ($domain = config('trivcash.admin.domain')) {
                $admin->domain($domain);
            }
            $admin->group(base_path('routes/admin.php'));

            Route::middleware('throttle:webhooks')->prefix('webhooks')->group(base_path('routes/webhooks.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        if ($proxies = array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))))) {
            $middleware->trustProxies(at: $proxies === ['*'] ? '*' : $proxies);
        }
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [EnsureUserIsActive::class]);
        $middleware->api(prepend: [ForceJsonResponse::class], append: [EnsureUserIsActive::class]);
        $middleware->alias([
            'admin.auth' => AdminAuthenticate::class,
            'admin.can' => AdminPermission::class,
            'admin.reauth' => AdminReauthenticate::class,
            'admin.reauth.for-resource' => AdminReauthForResource::class,
        ]);
        $middleware->redirectGuestsTo(fn (Request $r) => $r->is(config('trivcash.admin.path', 'admin').'/*') ? route('admin.login') : route('login'));
        $middleware->redirectUsersTo(fn (Request $r) => $r->is(config('trivcash.admin.path', 'admin').'/*') ? route('admin.dashboard') : route('app.dashboard'));
        $middleware->validateCsrfTokens(except: ['webhooks/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        $exceptions->dontReport([IntegrationUnavailable::class]);

        // Consistent JSON error envelope for the API: {message, code, errors?}
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                if ($e instanceof IntegrationUnavailable) {
                    return response()->view('errors.unavailable', ['message' => $e->getMessage()], 503);
                }

                return null;
            }

            [$status, $code, $message, $errors] = match (true) {
                $e instanceof ValidationException => [422, 'validation_failed', 'Some fields need attention.', $e->errors()],
                $e instanceof AuthenticationException => [401, 'unauthenticated', 'Please sign in again.', null],
                $e instanceof AuthorizationException => [403, 'forbidden', 'You do not have access to this resource.', null],
                // Not found and not yours look identical, so IDs cannot be probed.
                $e instanceof ModelNotFoundException, $e instanceof NotFoundHttpException => [404, 'not_found', 'Not found.', null],
                $e instanceof ThrottleRequestsException => [429, 'rate_limited', 'Too many requests. Please wait and try again.', null],
                $e instanceof IntegrationUnavailable => [503, 'integration_unavailable', $e->getMessage(), null],
                $e instanceof HttpExceptionInterface => [$e->getStatusCode(), 'http_'.$e->getStatusCode(), $e->getMessage() ?: 'Request failed.', null],
                default => [500, 'server_error', 'Something went wrong on our side.', null],
            };

            $body = ['message' => $message, 'code' => $code];
            if ($errors) {
                $body['errors'] = $errors;
            }
            if ($status === 500 && config('app.debug')) {
                $body['debug'] = ['exception' => class_basename($e), 'message' => $e->getMessage()];
            }
            $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

            return response()->json($body, $status, $headers);
        });
    })->create();
