<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Wholesale form now asks for the governorate (approved design). */
    public function up(): void
    {
        Schema::table('wholesale_requests', function (Blueprint $table) {
            $table->string('governorate')->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('wholesale_requests', function (Blueprint $table) {
            $table->dropColumn('governorate');
        });
    }
};
