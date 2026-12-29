<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Order from the Gulf": what a buyer asks the store to bring (docs/15-pre-launch.md, part 58, D-545).
 * A new table only; nothing in the existing ones changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('special_requests', function (Blueprint $table) {
            $table->id();
            // From the same count as the orders, so one number is never both.
            $table->unsignedBigInteger('number')->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('phone', 20)->index();
            $table->string('city', 100);
            $table->string('item', 500);
            // On the private disk.
            $table->string('photo')->nullable();
            $table->decimal('budget', 12, 3)->nullable();
            $table->string('status', 20)->default('new')->index();
            // When each state was reached: {"contacted": "2026-12-30T10:00:00Z"}.
            $table->json('dates')->nullable();
            // What the store offered: the price without delivery, and the deposit of it at the percent of that day.
            $table->decimal('price', 12, 3)->nullable();
            $table->decimal('deposit', 12, 3)->nullable();
            $table->unsignedTinyInteger('deposit_percent')->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('special_requests');
    }
};
