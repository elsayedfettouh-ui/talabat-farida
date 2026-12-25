<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Buyers waiting for a variant that ran out (docs/15-pre-launch.md, part 48, D-533).
 * A new table only; nothing in the existing ones changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            // One of the two: a buyer signed in with Google, told by email; or a guest's mobile, told by the store.
            $table->foreignId('customer_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('phone', 11)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unique(['product_variant_id', 'customer_id']);
            $table->unique(['product_variant_id', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_alerts');
    }
};
