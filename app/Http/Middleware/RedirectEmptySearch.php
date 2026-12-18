<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An empty search has nothing to show. It used to render «نتائج البحث عن:
 * category» with zero products, which is where the home page's «تسوق
 * دلوقتي» button landed. Send it to the shop front instead.
 */
class RedirectEmptySearch
{
    public function handle(Request $request, Closure $next): Response
    {
        if (trim((string) $request->query('q', '')) === '') {
            return redirect()->route('home');
        }

        return $next($request);
    }
}
