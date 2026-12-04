<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Buyer orders; never deleted (docs/03-database.md, table 15). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('number')->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('phone', 20)->index();
            $table->string('city', 100);
            $table->string('area', 100);
            $table->string('address');
            $table->text('note')->nullable();
            $table->string('payment_method', 20);
            $table->char('currency', 3);
            $table->decimal('subtotal', 12, 3);
            $table->decimal('shipping_total', 12, 3);
            $table->decimal('tax_total', 12, 3);
            $table->decimal('total', 12, 3);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
