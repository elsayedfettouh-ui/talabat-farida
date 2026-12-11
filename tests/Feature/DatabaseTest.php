<?php

namespace Tests\Feature;

use App\Catalog\Catalog;
use App\Catalog\MockCatalog;
use App\Enums\MerchantPermission;
use App\Enums\MerchantStatus;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\MerchantUser;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Support\Money;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Tests\TestCase;

/** Store tables and the database catalog (docs/03-database.md). */
class DatabaseTest extends TestCase
{
    public function test_all_store_tables_exist_and_users_is_gone(): void
    {
        $tables = [
            'admins', 'merchants', 'merchant_documents', 'merchant_users', 'customers', 'customer_addresses',
            'email_codes', 'governorates', 'categories', 'products', 'product_options', 'product_option_values', 'product_variants',
            'product_images', 'product_revisions', 'orders', 'merchant_orders', 'order_items', 'settings',
        ];
        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
        $this->assertFalse(Schema::hasTable('users'));
        $this->assertFalse(Schema::hasColumn('product_variants', 'image_id'));
    }

    public function test_demo_catalog_matches_the_preview_data(): void
    {
        $db = app(Catalog::class);
        $mock = new MockCatalog;

        $this->assertSame(
            array_map(fn ($c) => [$c->slug, $c->name, $c->art], $mock->categories()),
            array_map(fn ($c) => [$c->slug, $c->name, $c->art], $db->categories()),
        );
        $this->assertSame(
            array_map(fn ($p) => [$p->sku, $p->name, $p->description, $p->price, $p->qty, $p->category, $p->art], $mock->products()),
            array_map(fn ($p) => [$p->sku, $p->name, $p->description, $p->price, $p->qty, $p->category, $p->art], $db->products()),
        );

        $owner = Merchant::where('is_owner', true)->sole();
        $this->assertSame('طلبات فريدة', $owner->trade_name);
        $this->assertSame(12, $owner->products()->count());
        $this->assertSame('EGP', Setting::read('currency'));
        $this->assertSame('149.000', ProductVariant::where('sku', 'TF-001')->value('price'));
    }

    public function test_buyer_sees_only_approved_products_of_approved_merchants(): void
    {
        $merchant = new Merchant(['trade_name' => 'تاجر', 'contact_name' => 'م', 'phone' => '01011111111', 'email' => 'm@example.test']);
        $merchant->save();
        $this->assertSame(MerchantStatus::Pending, $merchant->fresh()->status);

        $product = new Product(['category_id' => Category::first()->id, 'name' => 'منتج تاجر', 'description' => 'وصف']);
        $product->merchant()->associate($merchant);
        $product->save();
        $product->variants()->create(['sku' => 'TF-0013', 'price' => '10.00', 'qty' => 3]);

        // The catalog is loaded once per request, so drop it before each check.
        $visible = function () {
            app()->forgetScopedInstances();

            return array_map(fn ($p) => $p->sku, app(Catalog::class)->products());
        };

        $this->assertNotContains('TF-0013', $visible(), 'pending product, pending merchant');

        $product->forceFill(['status' => ProductStatus::Approved])->save();
        $this->assertNotContains('TF-0013', $visible(), 'merchant not approved yet');

        $merchant->forceFill(['status' => MerchantStatus::Approved])->save();
        $this->assertContains('TF-0013', $visible());
        $this->followingRedirects()->get('/products/TF-0013')->assertOk()->assertSee('منتج تاجر');

        $merchant->forceFill(['status' => MerchantStatus::Suspended])->save();
        $this->assertNotContains('TF-0013', $visible(), 'suspended merchant');

        $merchant->forceFill(['status' => MerchantStatus::Approved])->save();
        $product->delete();
        $this->assertNotContains('TF-0013', $visible(), 'soft-deleted product');
        $this->assertNotNull(Product::withTrashed()->find($product->id));
    }

    public function test_status_fields_are_not_mass_assignable(): void
    {
        $merchant = new Merchant(['trade_name' => 'تاجر', 'status' => 'approved', 'is_owner' => true]);
        $this->assertFalse($merchant->getAttribute('is_owner'));
        $this->assertSame('pending', $merchant->getAttributes()['status']);
    }

    public function test_staff_permissions(): void
    {
        $owner = Merchant::where('is_owner', true)->sole();
        $staff = $owner->users()->create([
            'name' => 'موظف', 'email' => 's@example.test', 'phone' => '01022222222',
            'password' => 'not-a-real-secret', 'permissions' => ['products', 'orders'],
        ]);

        $this->assertTrue($staff->allows(MerchantPermission::Products));
        $this->assertFalse($staff->allows(MerchantPermission::Reports));

        $primary = new MerchantUser;
        $primary->forceFill(['is_primary' => true]);
        $this->assertTrue($primary->allows(MerchantPermission::Reports));
    }

    public function test_variant_label_from_two_options(): void
    {
        $product = Product::first();
        $color = $product->options()->create(['name' => 'اللون', 'position' => 1]);
        $size = $product->options()->create(['name' => 'المقاس', 'position' => 2]);
        $red = $color->values()->create(['value' => 'أحمر']);
        $large = $size->values()->create(['value' => 'كبير']);

        $variant = $product->variants()->create([
            'sku' => 'TF-001-RL', 'price' => '149.00', 'qty' => 1,
            'option_value1_id' => $red->id, 'option_value2_id' => $large->id,
        ]);

        $this->assertSame('أحمر / كبير', $variant->label());
        $this->assertNull($product->variants()->first()->label());
    }

    public function test_stored_amounts_convert_without_rounding(): void
    {
        $this->assertSame('149.00', Money::fromStored('149.000'));
        $this->assertSame('0.50', Money::fromStored('0.500'));
        $this->expectException(InvalidArgumentException::class);
        Money::fromStored('1.235');
    }
}
