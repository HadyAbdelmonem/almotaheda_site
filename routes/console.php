<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Unpaid card orders expire after 60 minutes (spec §4.8, Phase 10).
// Bank-transfer orders never auto-expire.
Schedule::command('payments:expire-card-orders')->hourly();

// DukkanOS sales that were refused or timed out are retried with the same
// idempotency key; a retry that DukkanOS already saw returns its stored
// outcome instead of selling twice.
Artisan::command('bridge:retry-sales {--limit=10}', function () {
    $service = app(\App\Services\OrderService::class);
    $sales = $service->retryPendingBridgeSales((int) $this->option('limit'));
    // A cancellation that could not reach DukkanOS leaves a posted invoice
    // behind; the same pass clears it.
    $releases = $service->retryPendingBridgeReleases((int) $this->option('limit'));
    $this->info(json_encode(['sales' => $sales, 'releases' => $releases], JSON_UNESCAPED_UNICODE));
})->purpose('Retry DukkanOS sales the bridge did not accept, and releases it did not cancel');

Schedule::command('bridge:retry-sales')->everyFifteenMinutes();
