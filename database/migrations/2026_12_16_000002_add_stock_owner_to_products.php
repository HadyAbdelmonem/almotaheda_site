<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Who owns a product's stock.
 *
 * 'site'     - the shop keeps this product's count itself. The bridge never
 *              asks DukkanOS about it, never pushes its sale, and nothing
 *              retries in the background.
 * 'dukkonos' - DukkanOS owns the stock: the bridge asks DukkanOS to accept
 *              every sale before the order is written here.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'stock_owner')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('stock_owner', 16)->default('site')->index();
            });
        }

        // Everything the bridge created is DukkanOS's stock; everything that
        // was on the site before the bridge keeps its stock here.
        DB::table('products')->update(['stock_owner' => 'site']);
        DB::table('products')->where('dukkonos_source', true)->update(['stock_owner' => 'dukkonos']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'stock_owner')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('stock_owner');
            });
        }
    }
};
