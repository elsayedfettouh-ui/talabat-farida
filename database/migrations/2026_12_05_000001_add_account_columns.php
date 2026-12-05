<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Columns added in section 12 (docs/12-accounts.md, part 8; D-084, D-089). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
        });

        Schema::table('merchant_users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('is_primary');
        });
    }

    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->dropColumn('two_factor_recovery_codes');
        });

        Schema::table('merchant_users', function (Blueprint $table) {
            $table->dropColumn('must_change_password');
        });
    }
};
