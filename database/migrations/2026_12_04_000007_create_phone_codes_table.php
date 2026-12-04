<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* One-time sign-in codes sent by phone (hashed) (docs/03-database.md, table 7). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phone_codes', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20);
            $table->string('guard', 20);
            $table->string('code_hash');
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            $table->index(['phone', 'guard']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phone_codes');
    }
};
