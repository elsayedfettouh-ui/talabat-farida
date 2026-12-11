<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Card payments through Moyasar are gone (D-229, D-238); merchant_payouts stays. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payments');
    }

    public function down(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('gateway', 20);
            $table->string('gateway_id', 64)->unique();
            $table->string('method', 20)->nullable();
            $table->string('card_brand', 20)->nullable();
            $table->char('card_last4', 4)->nullable();
            $table->decimal('amount', 12, 3);
            $table->char('currency', 3);
            $table->string('status', 20);
            $table->string('message')->nullable();
            $table->timestamps();
        });
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('merchant_order_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 3);
            $table->string('reason')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('error')->nullable();
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 20);
            $table->string('event_id', 64);
            $table->string('type', 40);
            $table->timestamp('created_at')->nullable();
            $table->unique(['gateway', 'event_id']);
        });
    }
};
