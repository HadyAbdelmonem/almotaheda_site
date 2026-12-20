<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Arabic name a brand is known by in DukkanOS. The bridge matches on it
 * so renaming a brand in the admin (to its international name) can never make
 * the next catalogue pull create a duplicate brand and move products onto it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->string('name_ar')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->dropColumn('name_ar');
        });
    }
};
