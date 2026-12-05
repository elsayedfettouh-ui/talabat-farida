<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cancel, return and shipping tax on each merchant's part of an order
 * (docs/06-orders.md, part 11, D-124, D-125, D-137). The orders tables are still empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->timestamp('cancelled_at')->nullable()->after('delivered_at');
            $table->string('cancelled_by', 10)->nullable()->after('cancelled_at');
            $table->string('cancel_reason')->nullable()->after('cancelled_by');
            $table->timestamp('returned_at')->nullable()->after('cancel_reason');
            $table->string('return_reason')->nullable()->after('returned_at');
            $table->decimal('shipping_tax', 12, 3)->default(0)->after('shipping_fee');
        });

        // The last order number given; the next order takes this plus one, from 1001 (D-127).
        $last = max(1000, (int) DB::table('orders')->max('number'));
        DB::table('settings')->insertOrIgnore(['key' => 'order_number', 'value' => (string) $last, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->dropColumn(['cancelled_at', 'cancelled_by', 'cancel_reason', 'returned_at', 'return_reason', 'shipping_tax']);
        });
        DB::table('settings')->where('key', 'order_number')->delete();
    }
};
