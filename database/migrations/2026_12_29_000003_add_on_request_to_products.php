<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Store products sold on request when they run out (docs/15-pre-launch.md, part 58.7, D-551).
 * New columns only; every product starts with the box off and every request without a product.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('on_request')->default(false)->after('from_gulf');
            // Its own time to bring it; empty follows the settings.
            $table->string('on_request_days', 50)->nullable()->after('on_request');
        });
        Schema::table('special_requests', function (Blueprint $table) {
            $table->foreignId('product_variant_id')->nullable()->after('customer_id')->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('qty')->default(1)->after('item');
            // The time told to the buyer on the product page, kept as it was that day; empty follows the settings.
            $table->string('days', 50)->nullable()->after('deposit_percent');
        });
    }

    public function down(): void
    {
        Schema::table('special_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_variant_id');
            $table->dropColumn(['qty', 'days']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['on_request', 'on_request_days']);
        });
    }
};
