<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Order lines with product data copied at order time (docs/03-database.md, table 17). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $table->string('product_name', 200);
            $table->string('variant_name', 100)->nullable();
            $table->string('sku', 50);
            $table->decimal('unit_price', 12, 3);
            $table->unsignedInteger('qty');
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 12, 3)->default(0);
            $table->string('commission_type', 10)->nullable();
            $table->decimal('commission_value', 12, 3)->nullable();
            $table->decimal('commission_amount', 12, 3)->default(0);
            $table->decimal('line_total', 12, 3);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
