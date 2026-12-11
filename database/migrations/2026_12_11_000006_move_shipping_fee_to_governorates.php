<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shipping is priced by governorate, not by merchant (D-218), and the super admin decides who keeps
 * it (D-232). Each shipment keeps that choice from when it was ordered (docs/14-egypt.md, part 5).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            $table->dropColumn('shipping_fee');
        });
        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->string('shipping_fee_to', 10)->default('merchant')->after('shipping_tax');
        });
    }

    public function down(): void
    {
        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->dropColumn('shipping_fee_to');
        });
        Schema::table('merchants', function (Blueprint $table) {
            $table->decimal('shipping_fee', 12, 3)->default(0);
        });
    }
};
