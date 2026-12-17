<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The shop's side of the DukkanOS bridge. DukkanOS owns stock and prices, so
 * a sale is accepted by DukkanOS first and only then recorded here; the
 * idempotency key makes a retried call harmless.
 */
final class DukkanosBridgeService
{
    public function enabled(): bool
    {
        return (bool) config('bridge.enabled') && (string) config('bridge.dukkonos_key') !== '';
    }

    /**
     * Ask DukkanOS to sell these lines. Returns ['ok' => bool, ...].
     *
     * @param  array<int, array{sku: string, quantity: string|float|int}>  $lines
     * @return array{ok: bool, error?: string, product?: string|null, retried?: bool}
     */
    public function sell(string $reference, array $lines, ?string $note = null): array
    {
        return $this->send('sell', $reference, [
            'reference' => $reference,
            'note' => $note,
            'lines' => array_map(fn ($line) => [
                'sku' => (string) $line['sku'],
                'quantity' => (string) $line['quantity'],
            ], $lines),
        ]);
    }

    /** Give the units back when the order could not be saved here. */
    public function release(string $reference): array
    {
        return $this->send('release', $reference, ['reference' => $reference]);
    }

    /**
     * One retry, same key, only when the connection failed: a timeout can
     * happen after DukkanOS committed, and the key is what stops a second
     * decrement.
     */
    private function send(string $path, string $reference, array $payload): array
    {
        $url = rtrim((string) config('bridge.dukkonos_url'), '/').'/api/bridge/'.$path;
        $attempts = 0;
        $lastError = 'unreachable';

        while ($attempts < 2) {
            $attempts++;
            try {
                $response = Http::withHeaders([
                    'X-Bridge-Key' => (string) config('bridge.dukkonos_key'),
                    'Accept' => 'application/json',
                ])->timeout((int) config('bridge.timeout', 8))->post($url, $payload);

                $body = $response->json();

                if (is_array($body) && array_key_exists('ok', $body)) {
                    return $body + ['retried' => $attempts > 1];
                }

                $lastError = 'bad_response_'.$response->status();
                Log::warning('dukkonos bridge: unexpected response', [
                    'path' => $path, 'status' => $response->status(), 'reference' => $reference,
                ]);

                return ['ok' => false, 'error' => $lastError];
            } catch (Throwable $e) {
                $lastError = 'unreachable';
                Log::warning('dukkonos bridge: call failed', [
                    'path' => $path, 'reference' => $reference, 'attempt' => $attempts,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return ['ok' => false, 'error' => $lastError];
    }

    /**
     * Pull the catalog DukkanOS holds. The site cannot be pushed to (the host
     * drops requests from a datacenter), so the same pull that drains stock
     * changes also asks for the catalog.
     *
     * @return array<string, mixed>
     */
    public function pullProducts(): array
    {
        $url = rtrim((string) config('bridge.dukkonos_url'), '/').'/api/bridge/products';

        try {
            $response = Http::withHeaders([
                'X-Bridge-Key' => (string) config('bridge.dukkonos_key'),
                'Accept' => 'application/json',
            ])->timeout((int) config('bridge.pull_timeout', 4))->get($url);

            $body = $response->json();
            if (! is_array($body) || ! array_key_exists('items', $body)) {
                return ['ok' => false, 'error' => 'bad_response_'.$response->status()];
            }

            $items = is_array($body['items']) ? $body['items'] : [];
            if ($items === []) {
                return ['ok' => true, 'count' => 0, 'created' => 0, 'updated' => 0, 'linked' => [], 'hidden' => 0, 'skipped' => []];
            }

            return ['ok' => true, 'count' => count($items)] + app(BridgeCatalogService::class)->apply($items);
        } catch (Throwable $e) {
            Log::warning('dukkonos bridge: catalog pull failed', ['error' => $e->getMessage()]);

            return ['ok' => false, 'error' => 'unreachable'];
        }
    }

    /**
     * Drain the changes DukkanOS queued. InfinityFree closes the connection on
     * requests from a datacenter host, so DukkanOS cannot call this site
     * directly; it queues the change the moment it happens and this pulls it.
     *
     * @return array<string, mixed>
     */
    public function pullChanges(): array
    {
        $url = rtrim((string) config('bridge.dukkonos_url'), '/').'/api/bridge/outbox';

        try {
            $response = Http::withHeaders([
                'X-Bridge-Key' => (string) config('bridge.dukkonos_key'),
                'Accept' => 'application/json',
            ])->timeout((int) config('bridge.pull_timeout', 4))->get($url);

            $body = $response->json();
            if (! is_array($body) || ! array_key_exists('items', $body)) {
                return ['ok' => false, 'error' => 'bad_response_'.$response->status()];
            }

            $items = is_array($body['items']) ? $body['items'] : [];
            if ($items === []) {
                return ['ok' => true, 'count' => 0, 'applied' => 0, 'unknown' => []];
            }

            $result = app(BridgeStockService::class)->apply($items);

            return ['ok' => true, 'count' => count($items)] + $result;
        } catch (Throwable $e) {
            Log::warning('dukkonos bridge: pull failed', ['error' => $e->getMessage()]);

            return ['ok' => false, 'error' => 'unreachable'];
        }
    }
}
