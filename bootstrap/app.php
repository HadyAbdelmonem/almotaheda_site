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

        // /admin access matrix (decided by the owner, 20 Dec 2026):
        //   guest                -> Filament redirects to the admin login (302)
        //   signed-in customer    -> 404, with nothing that hints the panel exists
        //   admin (is_admin)      -> 200
        //   staff with a limited role -> 403 (not built yet; the role model is
        //                                still an open decision)
        //
        // A customer is refused by Filament's panel check with a 403; this turns
        // that into the site's ordinary not-found page instead of a redirect,
        // so a customer never learns there is a panel here. Matched on the status
        // code, not the class: this Laravel version's abort() throws a plain
        // HttpException for 403.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, Request $request) {
            if (! in_array($e->getStatusCode(), [403, 404], true)) {
                return null;
            }

            if (! $request->is('admin', 'admin/*') || $request->expectsJson()) {
                return null;
            }

            // Never bounce the login screen onto itself.
            if ($request->is('admin/login', 'admin/login/*', 'admin/password-reset', 'admin/password-reset/*')) {
                return null;
            }

            $user = $request->user();

            // Owner decision, 21 Dec 2026: a guest or an expired session must
            // land on the login screen — a stale cookie used to turn /admin into
            // «الصفحة دي مش موجودة», which reads as a broken panel. A signed-in
            // customer still gets the not-found page, so nobody learns the panel
            // is here; an admin never reaches this branch.
            if (! $user) {
                return redirect()->guest(url('/admin/login'));
            }

            if (! $user->is_admin) {
                return response()->view('errors.404', [], 404);
            }

            return null;
        });
    })->create();
