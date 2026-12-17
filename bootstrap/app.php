<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SyncFromDukkanos;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // CSRF exemption for the EXACT Paymob server-to-server callback
        // route only (spec §9). That route is authenticated by HMAC
        // signature verification instead; every other route keeps CSRF.
        $middleware->validateCsrfTokens(except: ['payments/paymob/callback']);

        // Security headers on every response, admin panel included: the
        // Filament panel runs its own middleware stack, not the `web` group,
        // so this is a GLOBAL middleware (audit, 18 Dec 2026: /admin could
        // be framed).
        $middleware->append(SecurityHeaders::class);

        // Drain DukkanOS's queue after the response is sent (see the class).
        $middleware->web(append: [
            SyncFromDukkanos::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
