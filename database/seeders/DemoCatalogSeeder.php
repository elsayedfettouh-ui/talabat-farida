<?php

namespace Database\Seeders;

use App\Enums\MerchantStatus;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Governorate;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Demo data only, for local and tests (D-079): the 12 products and 5 categories
 * of the approved preview, sold by the owner's own store. The contact details
 * are placeholders; the real owner store is set up in sections 12 and 08.
 */
class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $data = require resource_path('mock/catalog.php');

        Setting::write('currency', 'EGP');
        Setting::write('tax_rate', '14.00');

        // Sample shipping for local and tests; production opens governorates from the panel (docs/14-egypt.md, part 5).
        foreach (['القاهرة' => '50.000', 'الجيزة' => '50.000', 'الإسكندرية' => '65.000', 'القليوبية' => '60.000', 'أسوان' => '90.000'] as $name => $fee) {
            Governorate::query()->where('name', $name)->update(['shipping_fee' => $fee, 'delivery_days' => '2 لـ 4 أيام', 'is_active' => true]);
        }

        $owner = new Merchant([
            'trade_name' => 'طلبات فريدة',
            'contact_name' => 'صاحب المتجر (تجريبي)',
            'phone' => '01000000000',
            'email' => 'owner@example.test',
        ]);
        $owner->forceFill(['status' => MerchantStatus::Approved, 'approved_at' => now(), 'is_owner' => true])->save();

        $categories = [];
        foreach ($data['categories'] as $i => $c) {
            $categories[$c['slug']] = Category::create([
                'name' => $c['name'], 'slug' => $c['slug'], 'art' => $c['art'] ?? null, 'sort_order' => $i + 1,
            ]);
        }

        // The file lists products newest first, so the first one gets the latest date.
        foreach ($data['products'] as $i => $p) {
            $at = now()->subMinutes($i);

            $product = new Product([
                'category_id' => $categories[$p['category']]->id,
                'name' => $p['name'],
                'description' => $p['description'],
            ]);
            $product->merchant()->associate($owner);
            $product->forceFill([
                'status' => ProductStatus::Approved,
                'approved_at' => $at,
                'created_at' => $at,
                'updated_at' => $at,
            ])->save();

            $product->variants()->create(['sku' => $p['sku'], 'price' => $p['price'], 'qty' => $p['qty']]);

            if (! empty($p['art'])) {
                $product->images()->create(['path' => 'demo/art/'.$p['art'].'.svg', 'position' => 0]);
            }
        }
    }
}
