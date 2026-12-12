<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The item card and the merchants' stock requests (docs/16-reports.md, parts 5.1 and 5.5).
 * Every variant on file, deleted ones too, starts with its current quantity as the opening balance (D-283).
 * No table on file changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->integer('qty');
            $table->unsignedInteger('balance');
            $table->string('reason')->nullable();
            $table->foreignId('merchant_order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('merchant_user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->index(['product_variant_id', 'id']);
        });

        Schema::create('stock_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $table->string('type', 10);
            $table->unsignedInteger('qty');
            $table->string('reason');
            $table->foreignId('merchant_user_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->string('reject_reason')->nullable();
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('stock_movement_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        $now = now();
        DB::table('product_variants')->orderBy('id')->select(['id', 'qty'])->chunk(500, function ($variants) use ($now) {
            DB::table('stock_movements')->insert($variants->map(fn ($v) => [
                'product_variant_id' => $v->id,
                'type' => 'opening',
                'qty' => (int) $v->qty,
                'balance' => (int) $v->qty,
                'created_at' => $now,
            ])->all());
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_requests');
        Schema::dropIfExists('stock_movements');
    }
};
