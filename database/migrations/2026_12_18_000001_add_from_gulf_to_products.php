<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The "وارد من الخليج" mark, set by the super admin (docs/15-pre-launch.md, part 35, D-474, D-477).
 * A new column, false for every product: no row changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('from_gulf')->default(false)->after('has_variants');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('from_gulf');
        });
    }
};
