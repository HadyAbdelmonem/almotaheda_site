<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * DukkanOS bridge (additive). DukkanOS is the source of truth for stock and
 * prices; these columns record what it pushed and which sale it accepted, so
 * a retry can be recognised instead of selling the same unit twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->decimal('dukkonos_price', 12, 2)->nullable()->after('sale_price');
            $table->timestamp('dukkonos_synced_at')->nullable()->after('dukkonos_price');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->string('bridge_ref', 64)->nullable()->unique()->after('order_number');
            $table->string('bridge_state', 20)->nullable()->after('bridge_ref');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropUnique(['bridge_ref']);
            $table->dropColumn(['bridge_ref', 'bridge_state']);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['dukkonos_price', 'dukkonos_synced_at']);
        });
    }
};
