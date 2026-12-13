<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\AuthenticateMobileToken;
use App\Http\Middleware\EnsurePublicSalesApiEnabled;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\RequireMobilePermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'mobile.auth' => AuthenticateMobileToken::class,
            'mobile.permission' => RequireMobilePermission::class,
            'public.sales.api' => EnsurePublicSalesApiEnabled::class,
        ]);

        $middleware->web([
            EnsureUserIsActive::class,
            EnsurePasswordIsChanged::class,
        ]);

        $middleware->append(AddSecurityHeaders::class);

        // Solo responde al dominio de APP_URL: otro Host podría colarse en los enlaces que se generan
        $middleware->trustHosts(
            at: fn () => ['^' . preg_quote((string) parse_url((string) config('app.url'), PHP_URL_HOST)) . '$'],
            subdomains: false
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (NotFoundHttpException $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Recurso no encontrado.'], 404);
            }

            return response()->view('errors.404', [], 404);
        });
    })
    ->create();
