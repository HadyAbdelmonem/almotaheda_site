<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

/**
 * Rebuild every product's search text with the separator rule added on
 * 22 Dec 2026 (see ArabicNormalizer::unifySeparators).
 *
 * A model code is stored as the admin typed it (`ELSW-CAB-2X1_5`) but a shopper
 * types it with a dot or a space, and the search text was built before that was
 * normalized, so products already in the database would not be found by the
 * code written any other way until each one was re-saved. This rewrites the
 * stored text once; `updated_at` is left alone because nothing about the
 * product itself changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Product::query()
            ->with(['brand', 'variants'])
            ->chunkById(200, function ($products): void {
                foreach ($products as $product) {
                    Product::query()
                        ->whereKey($product->getKey())
                        ->toBase()
                        ->update(['search_text' => Product::buildSearchText($product)]);
                }
            });
    }

    public function down(): void
    {
        // Nothing to undo: the previous text is derived data, and the next
        // product save rebuilds it either way.
    }
};
