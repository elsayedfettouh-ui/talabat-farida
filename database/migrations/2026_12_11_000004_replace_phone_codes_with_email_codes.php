<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Codes go by email, not by text (docs/14-egypt.md, part 3, D-224). The old table held only short-lived codes. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_codes', function (Blueprint $table) {
            $table->id();
            $table->string('email', 191);
            $table->string('purpose', 20);
            $table->string('code_hash');
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            $table->index(['email', 'purpose']);
        });
        Schema::dropIfExists('phone_codes');
    }

    public function down(): void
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
        Schema::dropIfExists('email_codes');
    }
};
