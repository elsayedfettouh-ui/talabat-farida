<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When a shipment was packed (docs/15-pre-launch.md, part 50, D-535). A new empty column: orders shipped
 * before this step keep it empty, because the time was never recorded.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->timestamp('ready_at')->nullable()->after('confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->dropColumn('ready_at');
        });
    }
};
