<?php

namespace App\Http\Middleware;

use App\Services\DukkanosBridgeService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Drains DukkanOS's change queue after the page has already been sent, so a
 * shopper never waits for it, and at most once every 30 seconds. This is the
 * site's only delivery path for DukkanOS changes: InfinityFree drops inbound
 * requests from a datacenter host, so DukkanOS cannot push to us.
 */
class SyncFromDukkanos
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! config('bridge.enabled') || (string) config('bridge.dukkonos_key') === '') {
            return;
        }

        if (! Cache::add('bridge.pull.lock', 1, 30)) {
            return;
        }

        try {
            app(DukkanosBridgeService::class)->pullChanges();
        } catch (\Throwable $e) {
            Log::warning('bridge pull crashed', ['error' => $e->getMessage()]);
        }
    }
}
