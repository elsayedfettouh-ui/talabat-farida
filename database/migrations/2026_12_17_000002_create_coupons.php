<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Discount coupons the store pays for (docs/15-pre-launch.md, part 21; D-394 to D-400).
 * New columns on orders and shipments are 0 or empty: no amount of an old order changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('type', 10);
            $table->decimal('value', 12, 3);
            $table->decimal('min_order', 12, 3)->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('max_uses')->nullable();
            $table->boolean('once_per_phone')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('coupon_id')->nullable()->after('total')->constrained()->nullOnDelete();
            $table->string('coupon_code', 30)->nullable()->after('coupon_id');
            $table->decimal('discount_total', 12, 3)->default(0)->after('coupon_code');
        });

        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->decimal('discount', 12, 3)->default(0)->after('total');
        });
    }

    public function down(): void
    {
        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->dropColumn('discount');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropColumn(['coupon_code', 'discount_total']);
        });
        Schema::dropIfExists('coupons');
    }
};
