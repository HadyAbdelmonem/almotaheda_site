<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * DukkanOS bridge (additive). Marks the products the bridge itself created, so
 * a push only ever updates those rows: a product that was already on the site
 * is linked, never rewritten, and is never hidden by the bridge either.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->boolean('dukkonos_source')->default(false)->after('dukkonos_synced_at');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('dukkonos_source');
        });
    }
};
