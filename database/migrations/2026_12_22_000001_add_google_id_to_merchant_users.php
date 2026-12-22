<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Merchants and their staff may sign in with Google too (docs/15-pre-launch.md, part 43, D-501). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchant_users', function (Blueprint $table) {
            $table->string('google_id', 64)->nullable()->unique()->after('merchant_id');
        });
    }

    public function down(): void
    {
        Schema::table('merchant_users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
        });
        Schema::table('merchant_users', function (Blueprint $table) {
            $table->dropColumn('google_id');
        });
    }
};
