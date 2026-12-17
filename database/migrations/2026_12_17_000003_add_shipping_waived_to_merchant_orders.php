<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Free shipping above an amount (docs/15-pre-launch.md, part 23.3; D-419): the governorate's shipping
 * price the buyer did not pay on a shipment. Old shipments get 0, so no amount of an old order changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->decimal('shipping_waived', 12, 3)->default(0)->after('shipping_tax');
        });
    }

    public function down(): void
    {
        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->dropColumn('shipping_waived');
        });
    }
};
