<?php

namespace App\Http\Middleware;

use App\Services\DukkanosBridgeService;
use App\Services\OrderService;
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

        // The catalog rides the same hook, a little less often: a product
        // created in DukkanOS reaches the shop without anyone clicking.
        if (Cache::add('bridge.catalog.lock', 1, 60)) {
            try {
                app(DukkanosBridgeService::class)->pullProducts();
            } catch (\Throwable $e) {
                Log::warning('bridge catalog pull crashed', ['error' => $e->getMessage()]);
            }
        }

        // Orders DukkanOS did not accept when they were placed get another go.
        // The sale is already safe on the shop, so this only catches up.
        if (Cache::add('bridge.sales.lock', 1, 120)) {
            try {
                app(OrderService::class)->retryPendingBridgeSales();
            } catch (\Throwable $e) {
                Log::warning('bridge sale retry crashed', ['error' => $e->getMessage()]);
            }
        }
    }
}
