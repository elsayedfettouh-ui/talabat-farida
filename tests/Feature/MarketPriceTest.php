<?php

namespace Tests\Feature;

use App\Admin\Commission;
use App\Admin\ProductReview;
use App\Livewire\Admin\ProductForm;
use App\Livewire\Admin\Settings;
use App\Models\Admin;
use App\Models\Merchant;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/**
 * The market price beside the store's own (docs/15-pre-launch.md, part 56, D-543): what the same model costs
 * in other stores, named as such, and never called a price before a discount.
 */
class MarketPriceTest extends TestCase
{
    use MakesOrders;

    private function admin(): void
    {
        $admin = Admin::query()->firstWhere('email', 'boss@example.test') ?? Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    private function product(string $price, ?string $market, ?string $was = null): Product
    {
        $product = Product::query()->visible()->where('has_variants', false)->has('variants')->orderBy('id')->firstOrFail();
        $product->variants()->update(['price' => $price, 'compare_at_price' => $was]);
        $product->forceFill(['market_price' => $market])->save();

        return $product->fresh();
    }

    private function text(string $url): string
    {
        // The catalog is read once per request.
        $this->app->forgetScopedInstances();
        $html = $this->get($url)->assertOk()->getContent();

        return preg_replace('/\s+/', ' ', strip_tags(preg_replace('#<(script|style)\b.*?</\1>#s', '', $html)));
    }

    public function test_the_card_and_the_product_page_name_the_market_price(): void
    {
        $product = $this->product('120.000', '150.000');

        $this->get('/c/'.$product->category->slug)->assertOk()
            ->assertSeeInOrder(['120.00', '<del class="was"', 'class="mkt">سعر السوق</span>', '150.00', '</del>', 'أقل من السوق بـ 20%', '-20%'], false);

        $page = $this->text('/products/'.$product->id);
        $this->assertStringContainsString('أقل من السوق بـ 20%', $page);
        $this->assertStringContainsString('سعر السوق هو أقل سعر متوفر', $page);
        $this->assertStringNotContainsString('خصم', $page);

        $english = $this->text('/en/products/'.$product->id);
        $this->assertStringContainsString('Market price', $english);
        $this->assertStringContainsString('20% below market', $english);
        $this->assertStringNotContainsString('before the discount', $english);
    }

    public function test_it_hides_when_the_store_is_not_cheaper(): void
    {
        foreach (['120.000', '119.000'] as $market) {
            $product = $this->product('120.000', $market);
            $this->assertStringNotContainsString('السوق', $this->text('/products/'.$product->id));
            $this->get('/c/'.$product->category->slug)->assertOk()->assertDontSee('class="mkt"', false);
        }
    }

    public function test_a_real_discount_comes_first(): void
    {
        $product = $this->product('120.000', '200.000', '150.000');

        $page = $this->text('/products/'.$product->id);
        $this->assertStringContainsString('خصم 20%', $page);
        $this->assertStringNotContainsString('السوق', $page);
    }

    public function test_the_market_price_takes_no_tax_and_the_percent_is_from_the_price_the_buyer_pays(): void
    {
        $product = $this->product('100.000', '150.000');
        Merchant::query()->whereKey($product->merchant_id)->update(['tax_enabled' => true]);

        // 100 + 14% = 114.00, and (150 - 114) / 150 = 24%.
        $this->get('/products/'.$product->id)->assertOk()->assertSeeInOrder(['114.00', '150.00'])->assertSee('أقل من السوق بـ 24%');

        // Cheaper before tax only: nothing to claim.
        $product->forceFill(['market_price' => '110.000'])->save();
        $this->assertStringNotContainsString('السوق', $this->text('/products/'.$product->id));
    }

    public function test_the_admin_writes_it_in_the_product_form(): void
    {
        $this->admin();
        $product = $this->ownerProduct('120.000');

        Livewire::test(ProductForm::class, ['product' => $product])->assertSee('سعر السوق')->assertSet('market_price', '')
            ->set('weight', '1')->set('market_price', '120')->call('save')->assertHasErrors('market_price')
            ->set('market_price', '١٥٠')->call('save')->assertHasNoErrors();
        $this->assertSame('150.000', $product->fresh()->market_price);
        $this->get('/admin/logs')->assertSee('سعر السوق');

        // Saved again as it is: no change. Emptied: gone.
        Livewire::test(ProductForm::class, ['product' => $product->fresh()])->assertSet('market_price', '150.00')
            ->call('save')->assertHasNoErrors();
        $this->assertSame('150.000', $product->fresh()->market_price);
        Livewire::test(ProductForm::class, ['product' => $product->fresh()])->set('market_price', '')->call('save')->assertHasNoErrors();
        $this->assertNull($product->fresh()->market_price);
    }

    public function test_the_merchant_never_sees_or_changes_it(): void
    {
        Storage::fake('public');
        $merchant = $this->taxedMerchant();
        $product = $merchant->products()->sole();
        $this->admin();
        Livewire::test(ProductForm::class, ['product' => $product])->assertSet('merchantProduct', true)
            ->set('newPhotos', [UploadedFile::fake()->image('a.jpg', 300, 300)])->set('market_price', '99999')->call('save')->assertHasNoErrors();
        $this->assertSame('99999.000', $product->fresh()->market_price);

        $this->actingAs($merchant->users()->sole(), 'merchant');
        Livewire::test(ProductForm::class, ['product' => $product->fresh(), 'forMerchant' => true])
            ->assertDontSee('سعر السوق')->assertSet('market_price', '')
            ->set('market_price', '1')->set('description', 'وصف جديد')->call('save')->assertHasNoErrors();

        $this->admin();
        ProductReview::approveRevision($product->fresh()->pendingRevision()->sole(), Commission::fromInput('percent', '10'));
        $this->assertSame('وصف جديد', $product->fresh()->description);
        $this->assertSame('99999.000', $product->fresh()->market_price);
    }

    public function test_a_currency_with_fewer_decimals_waits_for_market_prices_too(): void
    {
        $this->product('120.000', '150.125');
        $count = new \ReflectionMethod(Settings::class, 'amountsNotFitting');

        $this->assertSame(1, $count->invoke(new Settings, 2));
        $this->assertSame(0, $count->invoke(new Settings, 3));
    }

    public function test_the_migration_writes_the_market_prices_and_empties_the_old_ones(): void
    {
        $prices = require database_path('content/market_prices.php');
        $this->assertCount(23, $prices);
        $this->assertCount(10, array_filter($prices));

        [$cheaper, $dearer] = [array_key_first($prices), array_key_last($prices)];
        $first = $this->ownerProduct('2099.000', '2899.000', $cheaper);
        $second = $this->ownerProduct('1999.000', '2700.000', $dearer, 1);
        $merchants = $this->taxedMerchant()->products()->sole();
        $merchants->forceFill(['name' => $cheaper])->save();
        $merchants->variants()->update(['compare_at_price' => '99999.000']);

        (require database_path('migrations/2026_12_29_000001_add_market_price_to_products.php'))->fill();

        $this->assertSame('2490.000', $first->fresh()->market_price);
        $this->assertNull($second->fresh()->market_price);
        $this->assertSame([null, null], [$first->variants()->value('compare_at_price'), $second->variants()->value('compare_at_price')]);
        // A merchant's product with the same name keeps its own prices.
        $this->assertNull($merchants->fresh()->market_price);
        $this->assertNotNull($merchants->variants()->value('compare_at_price'));

        $this->get('/products/'.$first->id)->assertOk()->assertSee('أقل من السوق بـ 15%');
    }

    /** The store's own products from the seeder, one after another. */
    private function ownerProduct(string $price, ?string $was = null, ?string $name = null, int $skip = 0): Product
    {
        $product = Product::query()->visible()->where('has_variants', false)->whereHas('merchant', fn ($q) => $q->where('is_owner', true))
            ->orderBy('id')->skip($skip)->firstOrFail();
        $product->variants()->update(['price' => $price, 'compare_at_price' => $was]);
        if ($name !== null) {
            $product->forceFill(['name' => $name])->save();
        }

        return $product->fresh();
    }
}
