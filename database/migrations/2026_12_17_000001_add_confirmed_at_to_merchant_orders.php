<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * When the store confirmed the order with the buyer (docs/15-pre-launch.md, part 20, D-407).
 * Merchants see a shipment once it has this date (D-412). Shipments that left "new" before the
 * confirm step existed were all shown to their merchants, so they get their order's date.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->timestamp('confirmed_at')->nullable()->after('status');
        });

        DB::table('merchant_orders')->where('status', '!=', 'new')->update(['confirmed_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->dropColumn('confirmed_at');
        });
    }
};
