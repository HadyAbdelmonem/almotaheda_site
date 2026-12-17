<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security response headers for every page (audit, 18 Dec 2026: the site
 * sent none at all).
 *
 * - X-Frame-Options DENY + CSP frame-ancestors 'none': /admin and /checkout
 *   could be framed and clickjacked with a signed-in session.
 * - X-Content-Type-Options nosniff: no MIME sniffing of uploaded receipts.
 * - Referrer-Policy: order and account URLs are not leaked to third parties.
 * - Permissions-Policy: nothing on the site uses camera, microphone or
 *   geolocation.
 * - Strict-Transport-Security: only on a secure request, so a plain-HTTP
 *   first visit is upgraded from then on.
 *
 * No full Content-Security-Policy yet: the app ships inline scripts
 * (Alpine, the Livewire bootstrap, the analytics snippet) and a strict CSP
 * needs a nonce pipeline first. frame-ancestors is set here because it is
 * the one directive that is safe on its own.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;

        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Content-Security-Policy', "frame-ancestors 'none'");
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
