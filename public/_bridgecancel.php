<?php
if (($_GET['k'] ?? '') !== 'bc-77d1e4') { http_response_code(404); exit('not found'); }
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
header('Content-Type: text/plain; charset=utf-8');

$ref = trim((string) ($_GET['ref'] ?? ''));
if ($ref === '') { exit("no ref\n"); }

$order = \App\Models\Order::query()->where('bridge_ref', $ref)->first();
echo 'order='.($order? $order->order_number.' state='.$order->bridge_state : 'none')."\n";

$bridge = app(\App\Services\DukkanosBridgeService::class);
echo 'release: '.json_encode($bridge->release($ref), JSON_UNESCAPED_UNICODE)."\n";
echo "DONE\n";
