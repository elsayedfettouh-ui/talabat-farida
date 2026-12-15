<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Which version of the terms each order and each store agreed to (docs/15-pre-launch.md, part 13.4, D-336).
 * Orders from before stay empty. Stores that agreed already get version 1, the same text they read.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('terms_version')->nullable()->after('currency');
        });
        Schema::table('merchants', function (Blueprint $table) {
            $table->unsignedInteger('terms_version')->nullable()->after('terms_accepted_at');
        });
        DB::table('merchants')->whereNotNull('terms_accepted_at')->update(['terms_version' => 1]);
    }

    public function down(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            $table->dropColumn('terms_version');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('terms_version');
        });
    }
};
