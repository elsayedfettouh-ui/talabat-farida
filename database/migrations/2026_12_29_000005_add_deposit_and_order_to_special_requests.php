<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The deposit as it was paid, what goes back when a special request is cancelled, and the order it becomes
 * (docs/15-pre-launch.md, part 58.9, D-553 to D-556). New columns only; an order line may now be without a product,
 * for what the store brought and never sold.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('special_requests', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable()->unique()->after('product_variant_id')->constrained()->restrictOnDelete();
            $table->decimal('deposit_paid', 12, 3)->nullable()->after('free_delivery');
            $table->string('deposit_method', 20)->nullable()->after('deposit_paid');
            // The day the buyer paid, in Cairo: the cancel fee counts from it.
            $table->date('deposit_paid_on')->nullable()->after('deposit_method');
            $table->unsignedTinyInteger('refund_percent')->nullable()->after('cancel_reason');
            $table->decimal('refund_fee', 12, 3)->nullable()->after('refund_percent');
            $table->decimal('refund_due', 12, 3)->nullable()->after('refund_fee');
            $table->timestamp('refunded_at')->nullable()->after('refund_due');
        });
        Schema::table('merchant_orders', function (Blueprint $table) {
            // Paid before the order was made, so it is not collected on delivery.
            $table->decimal('deposit', 12, 3)->default(0)->after('discount');
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable()->change();
            $table->unsignedBigInteger('product_variant_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // A line without a product cannot go back to needing one, so the columns stay open once there is one.
        if (! DB::table('order_items')->whereNull('product_id')->orWhereNull('product_variant_id')->exists()) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->unsignedBigInteger('product_id')->nullable(false)->change();
                $table->unsignedBigInteger('product_variant_id')->nullable(false)->change();
            });
        }
        Schema::table('merchant_orders', function (Blueprint $table) {
            $table->dropColumn('deposit');
        });
        Schema::table('special_requests', function (Blueprint $table) {
            $table->dropForeign(['order_id']);
            $table->dropUnique(['order_id']);
            $table->dropColumn(['order_id', 'deposit_paid', 'deposit_method', 'deposit_paid_on', 'refund_percent', 'refund_fee', 'refund_due', 'refunded_at']);
        });
    }
};
