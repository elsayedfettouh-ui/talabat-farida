<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Buyers' return requests, product ratings and wishlists (docs/15-pre-launch.md, parts 29 to 31).
 * New tables only; nothing in the existing ones changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        // One shipment per request; the products the buyer marked are a note for the store (D-457).
        Schema::create('return_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('merchant_order_id')->constrained()->restrictOnDelete();
            $table->json('items');
            $table->string('reason', 30);
            $table->string('note', 500)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->string('reject_reason')->nullable();
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        // One rating per order line (D-461); shown only once approved (D-462).
        Schema::create('product_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('stars');
            $table->string('comment', 1000)->nullable();
            $table->string('name', 100)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->index(['product_id', 'status']);
        });

        // Signed-in buyers only (D-465).
        Schema::create('wishlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->unique(['customer_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlist_items');
        Schema::dropIfExists('product_ratings');
        Schema::dropIfExists('return_requests');
    }
};
