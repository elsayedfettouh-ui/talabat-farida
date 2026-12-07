<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * When the buyer was told a shipment shipped and was delivered, so each message goes
 * once even after a super admin correction (docs/06-orders.md, part 7, BUG-010, D-209).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->timestamp('buyer_told_shipped_at')->nullable()->after('delivered_at');
            $table->timestamp('buyer_told_delivered_at')->nullable()->after('buyer_told_shipped_at');
        });

        // Shipments already shipped or delivered had their message when they got there.
        DB::table('merchant_orders')->whereNotNull('shipped_at')->update(['buyer_told_shipped_at' => DB::raw('shipped_at')]);
        DB::table('merchant_orders')->whereNotNull('delivered_at')->update(['buyer_told_delivered_at' => DB::raw('delivered_at')]);
    }

    public function down(): void
    {
        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->dropColumn(['buyer_told_shipped_at', 'buyer_told_delivered_at']);
        });
    }
};
