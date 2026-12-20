<?php
if (($_GET['k'] ?? '') !== 'bd-31c9f2') { http_response_code(404); exit('not found'); }
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
header('Content-Type: text/plain; charset=utf-8');

echo 'enabled='.var_export((bool) config('bridge.enabled'), true)
    .' url='.(string) config('bridge.dukkonos_url')
    .' key_len='.strlen((string) config('bridge.dukkonos_key'))
    .' timeout='.(string) config('bridge.timeout')."\n";

echo 'stock_owner: '.json_encode(\App\Models\Product::query()->selectRaw('stock_owner, count(*) c')->groupBy('stock_owner')->pluck('c','stock_owner'), JSON_UNESCAPED_UNICODE)."\n";

$d = \App\Models\Product::query()->where('stock_owner','dukkonos')->limit(40)->get(['id','model_code','name','is_active']);
echo 'dukkonos_owned='.$d->count()."\n";
foreach ($d as $p) { echo '  #'.$p->id.' sku='.$p->model_code.' active='.(int)$p->is_active.' '.$p->name."\n"; }

$cols = \Illuminate\Support\Facades\Schema::getColumnListing('orders');
echo 'order_columns: '.implode(',', $cols)."\n";
$o = \Illuminate\Support\Facades\DB::table('orders')->orderByDesc('id')->limit(6)->get();
echo "orders:\n";
foreach ($o as $x) { $a=(array)$x; echo '  #'.$a['id'].' '.($a['order_number'] ?? '-').' status='.($a['status'] ?? '-').' bridge='.($a['bridge_state'] ?? '-').' ref='.substr((string)($a['bridge_ref'] ?? ''),0,8).' total='.($a['total'] ?? $a['grand_total'] ?? '-').' '.($a['created_at'] ?? '')."\n"; }

echo "log tail (dukkonos):\n";
$log = storage_path('logs/laravel.log');
$lines = @file($log) ?: [];
$hits = array_values(array_filter($lines, fn ($l) => stripos($l, 'dukkonos') !== false));
foreach (array_slice($hits, -6) as $l) { echo '  '.substr(trim($l), 0, 220)."\n"; }
echo "DONE\n";
