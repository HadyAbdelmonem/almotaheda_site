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

        // A signed-in customer who opens /admin gets a bare 403 from Filament's
        // panel check. Sign them out and send them to the admin login with a
        // reason instead of a dead end.
        //
        // Matched on the status code, not the class: this Laravel version's
        // abort() throws a plain HttpException for 403, so a handler typed to
        // AccessDeniedHttpException never ran and the visitor saw the bare
        // page. Verified on the live site (20 Dec 2026) by signing in as a
        // customer and opening /admin.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() !== 403) {
                return null;
            }

            if (! $request->is('admin', 'admin/*') || $request->expectsJson()) {
                return null;
            }

            $user = $request->user();
            if (! $user || $user->is_admin) {
                return null;
            }

            auth()->guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // The notice is a nicety; the redirect must happen even if the
            // notification cannot be queued outside a Livewire request.
            try {
                \Filament\Notifications\Notification::make()
                    ->title('هذا الحساب ليس حساب إدارة')
                    ->body('سجّل الدخول بحساب الإدارة للوصول إلى لوحة التحكم.')
                    ->warning()
                    ->send();
            } catch (\Throwable $notice) {
                report($notice);
            }

            return redirect('/admin/login');
        });
    })->create();
