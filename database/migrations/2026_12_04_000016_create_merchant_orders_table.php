<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* One sub-order per merchant in an order (docs/03-database.md, table 16). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('merchant_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('new')->index();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->decimal('subtotal', 12, 3);
            $table->decimal('shipping_fee', 12, 3);
            $table->decimal('tax_total', 12, 3);
            $table->decimal('commission_total', 12, 3)->default(0);
            $table->decimal('total', 12, 3);
            $table->timestamps();
            $table->unique(['order_id', 'merchant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_orders');
    }
};
