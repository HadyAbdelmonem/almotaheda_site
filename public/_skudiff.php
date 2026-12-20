<?php
if (($_GET['k'] ?? '') !== 'sd-4a8e12') { http_response_code(404); exit('not found'); }
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
header('Content-Type: text/plain; charset=utf-8');

$bridge = app(\App\Services\DukkanosBridgeService::class);

// Dukkan's own catalogue, read through the same bridge the shop uses.
$url = rtrim((string) config('bridge.dukkonos_url'), '/').'/api/bridge/products';
try {
    $res = \Illuminate\Support\Facades\Http::withHeaders([
        'X-Bridge-Key' => (string) config('bridge.dukkonos_key'),
        'Accept' => 'application/json',
    ])->timeout(20)->get($url);
    $body = $res->json();
} catch (\Throwable $e) {
    exit('dukkan unreachable: '.$e->getMessage()."\n");
}

if (! is_array($body) || ! ($body['ok'] ?? false)) {
    exit('dukkan refused: '.json_encode($body, JSON_UNESCAPED_UNICODE)."\n");
}

$theirSkus = [];
foreach (($body['items'] ?? []) as $item) {
    $sku = strtoupper(trim((string) ($item['sku'] ?? '')));
    if ($sku !== '') { $theirSkus[$sku] = $item['name'] ?? ''; }
}
echo 'dukkan_products='.count($theirSkus)."\n";

$ours = \App\Models\Product::query()
    ->where('stock_owner', 'dukkonos')
    ->orderBy('model_code')
    ->get(['id', 'model_code', 'name', 'is_active']);

$missing = [];
foreach ($ours as $p) {
    $sku = strtoupper(trim((string) $p->model_code));
    if ($sku === '' || ! isset($theirSkus[$sku])) {
        $missing[] = $p;
    }
}

echo 'shop_dukkonos_owned='.$ours->count()."\n";
echo 'missing_in_dukkan='.count($missing)."\n";
foreach ($missing as $p) {
    echo '  #'.$p->id.' sku="'.$p->model_code.'" active='.(int) $p->is_active.' '.$p->name."\n";
}
// The four SKUs that failed on 16 Dec: where are they now?
echo "old_failing_skus:\n";
foreach (['DRL-1050','DRL-800','FAN-56','DRL-650'] as $sku) {
    $p = \App\Models\Product::query()->whereRaw('UPPER(TRIM(model_code)) = ?', [$sku])->first(['id','model_code','stock_owner','is_active','name']);
    echo '  '.$sku.': '.($p === null ? 'not on the shop' : '#'.$p->id.' owner='.($p->stock_owner ?? 'site').' active='.(int)$p->is_active.' '.$p->name).' | in_dukkan='.(isset($theirSkus[$sku]) ? 'yes' : 'no')."\n";
}

// Any product on the shop (any owner) whose SKU Dukkan does not know: these
// are the only ones that could ever fail a bridge sale.
$all = \App\Models\Product::query()->where('is_active', true)->get(['id','model_code','name','stock_owner']);
$orphans = [];
foreach ($all as $p) {
    $sku = strtoupper(trim((string) $p->model_code));
    if ($sku !== '' && ! isset($theirSkus[$sku]) && $p->stock_owner === 'dukkonos') { $orphans[] = $p; }
}
echo 'active_dukkonos_owned_missing='.count($orphans)."\n";
echo "DONE\n";
