<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A merchant's request to change its sensitive data, waiting for the super admin
 * (docs/13-merchant.md, part 5, D-116). The old data stays in use until approval.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('merchant_user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('data');
            $table->json('documents');
            $table->string('status', 20)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['merchant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_change_requests');
    }
};
