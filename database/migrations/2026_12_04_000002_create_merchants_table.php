<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Merchant stores, including the owner's own store (is_owner) (docs/03-database.md, table 2). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchants', function (Blueprint $table) {
            $table->id();
            $table->string('trade_name', 150);
            $table->string('contact_name', 100);
            $table->string('phone', 20)->index();
            $table->string('email', 191)->index();
            $table->string('cr_number', 30)->nullable();
            $table->string('iban', 34)->nullable();
            $table->string('vat_number', 20)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->boolean('tax_enabled')->default(false);
            $table->decimal('shipping_fee', 12, 3)->default(0);
            $table->boolean('is_owner')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchants');
    }
};
