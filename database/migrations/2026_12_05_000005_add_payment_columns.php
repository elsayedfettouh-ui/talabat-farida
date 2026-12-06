<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Payment state on the order, and the carrier and tracking number on each shipment
 * (docs/07-payments-shipping.md, part 15). Orders placed before this were all cash on delivery.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_status', 20)->default('on_delivery')->after('payment_method')->index();
            $table->timestamp('payment_expires_at')->nullable()->after('payment_status');
            $table->timestamp('paid_at')->nullable()->after('payment_expires_at');
        });
        DB::table('orders')->update(['payment_status' => 'on_delivery']);

        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->string('carrier', 50)->nullable()->after('shipped_at');
            $table->string('tracking_number', 50)->nullable()->after('carrier');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['payment_status']);
            $table->dropColumn(['payment_status', 'payment_expires_at', 'paid_at']);
        });
        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->dropColumn(['carrier', 'tracking_number']);
        });
    }
};
