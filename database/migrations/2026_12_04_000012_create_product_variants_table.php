<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Sellable variants; a product without options has one hidden variant (docs/03-database.md, table 12). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('sku', 50)->unique();
            $table->foreignId('option_value1_id')->nullable()->constrained('product_option_values')->nullOnDelete();
            $table->foreignId('option_value2_id')->nullable()->constrained('product_option_values')->nullOnDelete();
            $table->decimal('price', 12, 3);
            $table->decimal('compare_at_price', 12, 3)->nullable();
            $table->unsignedInteger('qty')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
