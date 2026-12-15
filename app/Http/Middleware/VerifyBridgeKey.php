<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates the DukkanOS bridge with one shared secret sent in the
 * X-Bridge-Key header. The secret lives in the environment only, never in
 * the repository, and is compared in constant time.
 */
class VerifyBridgeKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('bridge.key');
        $given = (string) $request->header('X-Bridge-Key', '');

        if ($expected === '' || $given === '' || ! hash_equals($expected, $given)) {
            return response()->json(['ok' => false, 'error' => 'unauthorized'], 401);
        }

        return $next($request);
    }
}
