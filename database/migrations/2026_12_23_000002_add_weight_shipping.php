<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shipping by weight and size, with each merchant's own prices (docs/14-egypt.md, part 5.1, D-510 to D-512).
 * Nothing changes for the buyer until a price per extra kilogram or a merchant's price is entered.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('governorates', function (Blueprint $table) {
            $table->decimal('extra_kg_fee', 12, 3)->default(0)->after('shipping_fee');
        });

        Schema::table('products', function (Blueprint $table) {
            // The parcel in centimetres; all three or none.
            $table->unsignedSmallInteger('length')->nullable()->after('weight');
            $table->unsignedSmallInteger('width')->nullable()->after('length');
            $table->unsignedSmallInteger('height')->nullable()->after('width');
        });

        // A merchant's price for a governorate. Without a row the store's price is used.
        Schema::create('merchant_shipping_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('governorate_id')->constrained()->cascadeOnDelete();
            $table->decimal('shipping_fee', 12, 3);
            $table->decimal('extra_kg_fee', 12, 3)->default(0);
            $table->string('delivery_days', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['merchant_id', 'governorate_id']);
        });

        Schema::table('merchant_orders', function (Blueprint $table) {
            // The weight shipping was charged for, in kilograms, as it was when the order was placed.
            $table->decimal('shipping_weight', 11, 3)->nullable()->after('shipping_waived');
        });
    }

    public function down(): void
    {
        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->dropColumn('shipping_weight');
        });
        Schema::dropIfExists('merchant_shipping_rates');
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['length', 'width', 'height']);
        });
        Schema::table('governorates', function (Blueprint $table) {
            $table->dropColumn('extra_kg_fee');
        });
    }
};
