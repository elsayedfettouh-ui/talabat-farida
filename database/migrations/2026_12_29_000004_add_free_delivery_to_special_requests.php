<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Free delivery on a special request whose price reaches the free shipping amount (docs/15-pre-launch.md, part 58.8, D-552).
 * One new column; a price saved before it keeps the delivery it was offered with.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('special_requests', function (Blueprint $table) {
            $table->boolean('free_delivery')->default(false)->after('deposit_percent');
        });
    }

    public function down(): void
    {
        Schema::table('special_requests', function (Blueprint $table) {
            $table->dropColumn('free_delivery');
        });
    }
};
