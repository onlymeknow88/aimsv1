<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            \Illuminate\Support\Facades\Route::middleware(['web'])
                ->group(base_path('routes/api.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');

        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->web(append: [
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'api/admin/*',
            'admin/*',
            'logout',
            'two-factor-challenge/*',
            'two-factor/*',
            'api/document-system/*',
            'api/csms/*',
            'api/pica/*',
            'api/coe/*',
            'api/field-leadership/*',
            'api/dashboard-portal/*',
            'api/ko/*',
            'api/audit/*',
            'two-factor-challenge/*',
        ]);

        $middleware->alias([
            'module.permission' => \App\Http\Middleware\CheckModulePermission::class,
            'admin.auth'        => \App\Http\Middleware\AdminMiddleware::class,
            'admin.session'     => \App\Http\Middleware\SetAdminSessionName::class,
            '2fa'               => \App\Http\Middleware\RequireTwoFactor::class,
        ]);

        $middleware->prependToPriorityList(
            \Illuminate\Session\Middleware\StartSession::class,
            \App\Http\Middleware\SetAdminSessionName::class
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return \App\Helpers\ResponseFormatter::error(
                    $e->validator->errors(),
                    422
                );
            }
        });
    })->create();
