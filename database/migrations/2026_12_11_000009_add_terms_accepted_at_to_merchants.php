<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** When the merchant agreed to the terms of sale (docs/15-pre-launch.md, part 10.3); stores from before stay empty. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            $table->timestamp('terms_accepted_at')->nullable()->after('approved_at');
        });
    }

    public function down(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            $table->dropColumn('terms_accepted_at');
        });
    }
};
