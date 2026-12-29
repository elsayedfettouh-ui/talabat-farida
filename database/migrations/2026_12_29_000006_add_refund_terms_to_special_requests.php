<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The cancel terms a special request was offered with, so a change in the settings is for later ones only
 * (docs/15-pre-launch.md, part 58.10, D-557). One new column; empty follows the settings until the deposit is paid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('special_requests', function (Blueprint $table) {
            $table->json('refund_terms')->nullable()->after('deposit_paid_on');
        });
    }

    public function down(): void
    {
        Schema::table('special_requests', function (Blueprint $table) {
            $table->dropColumn('refund_terms');
        });
    }
};
