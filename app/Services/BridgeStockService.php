<?php

namespace App\Services;

use App\Models\Product;
use App\Support\ArabicNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Applies a stock (and price) push from DukkanOS. DukkanOS is the source of
 * truth: its price becomes the selling price and is remembered separately so
 * the shop's own price field cannot silently win later.
 */
final class BridgeStockService
{
    /**
     * @param  array<int, array{sku: string, quantity?: mixed, price?: mixed}>  $items
     * @return array{applied: int, unknown: array<int, string>, skipped: int}
     */
    public function apply(array $items): array
    {
        $applied = 0;
        $skipped = 0;
        $unknown = [];

        foreach ($items as $item) {
            $sku = trim((string) ($item['sku'] ?? ''));
            if ($sku === '') {
                $skipped++;

                continue;
            }

            $product = Product::query()
                ->whereRaw('UPPER(TRIM(model_code)) = ?', [mb_strtoupper($sku)])
                ->first();

            if ($product === null) {
                $unknown[] = $sku;

                continue;
            }

            $fields = [];

            if (array_key_exists('quantity', $item) && $item['quantity'] !== null && $item['quantity'] !== '') {
                $fields['stock_quantity'] = (string) $item['quantity'];
            }

            if (array_key_exists('price', $item) && $item['price'] !== null && $item['price'] !== '') {
                $price = number_format((float) $item['price'], 2, '.', '');
                $fields['price'] = $price;
                $fields['dukkonos_price'] = $price;
            }

            if ($fields === []) {
                $skipped++;

                continue;
            }

            $fields['dukkonos_synced_at'] = now();

            DB::table('products')->where('id', $product->id)->update($fields);
            $applied++;
        }

        if ($unknown !== []) {
            Log::warning('dukkonos bridge: stock push for unknown SKUs', ['skus' => $unknown]);
        }

        return ['applied' => $applied, 'unknown' => $unknown, 'skipped' => $skipped];
    }
}
