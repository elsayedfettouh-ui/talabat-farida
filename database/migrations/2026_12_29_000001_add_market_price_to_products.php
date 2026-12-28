<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The market price beside the store's own (docs/15-pre-launch.md, part 56, D-543). An empty column, then once,
 * for the owner's products in database/content/market_prices.php by their exact Arabic name: the market price
 * where the store is cheaper, and no "price before the discount": the store is new, so there is no earlier
 * price to show yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('market_price', 12, 3)->nullable()->after('brand');
        });

        $this->fill();
    }

    /** Only the owner's products; a merchant's prices are his own. */
    public function fill(): void
    {
        $owners = DB::table('merchants')->where('is_owner', true)->pluck('id');
        foreach (require database_path('content/market_prices.php') as $name => $price) {
            $ids = DB::table('products')->whereIn('merchant_id', $owners)->where('name', $name)->pluck('id');
            DB::table('products')->whereIn('id', $ids)->update(['market_price' => $price]);
            DB::table('product_variants')->whereIn('product_id', $ids)->update(['compare_at_price' => null]);
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('market_price');
        });
    }
};
