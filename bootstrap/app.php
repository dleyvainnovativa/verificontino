<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'auth.integrator' => App\Http\Middleware\AuthenticateIntegrator::class,
        ]);

        // Send unauthenticated dashboard visitors to the admin login.
        $middleware->redirectGuestsTo(fn() => route('admin.login'));

        // Behind a TLS-terminating proxy (Caddy for local mobile testing, an
        // ALB/ELB in production) Laravel must honor X-Forwarded-Proto so that
        // route()/asset() keep the real https scheme — otherwise generated URLs
        // come out as http:// and the browser blocks them as mixed content.
        // In production, narrow `at:` to the proxy's IP/CIDR if the app can be
        // reached without going through it.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR |
                Request::HEADER_X_FORWARDED_HOST |
                Request::HEADER_X_FORWARDED_PORT |
                Request::HEADER_X_FORWARDED_PROTO
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
