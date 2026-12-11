<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Forgot password" links for merchants and their staff (docs/14-egypt.md, part 3, D-224). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_password_reset_tokens', function (Blueprint $table) {
            $table->string('email', 191)->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_password_reset_tokens');
    }
};
