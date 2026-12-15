<?php

use App\Http\Middleware\VerifyBridgeKey;
use App\Services\BridgeStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * DukkanOS bridge (machine to machine). Every route here is authenticated by
 * the shared secret in the X-Bridge-Key header, never by a session.
 */
Route::prefix('bridge')->middleware([VerifyBridgeKey::class])->group(function (): void {
    Route::get('/ping', fn () => response()->json([
        'ok' => true,
        'app' => 'alsafa-shop',
        'time' => now()->toIso8601String(),
    ]));

    // DukkanOS pushes stock and prices as they change.
    Route::post('/stock', function (Request $request, BridgeStockService $stock) {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:500'],
            'items.*.sku' => ['required', 'string', 'max:64'],
            'items.*.quantity' => ['nullable', 'numeric'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $result = $stock->apply($data['items']);

        return response()->json(['ok' => true] + $result);
    });
});
