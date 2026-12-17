<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Deleted coupons and payouts go to the trash instead of away (docs/15-pre-launch.md, part 33, D-470).
 * A new empty column: no row changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['coupons', 'merchant_payouts'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        foreach (['coupons', 'merchant_payouts'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
