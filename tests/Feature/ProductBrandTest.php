<?php

namespace Tests\Feature;

use App\Admin\Commission;
use App\Admin\ProductReview;
use App\Livewire\Admin\ProductForm;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Merchant;
use App\Models\Product;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** The product's brand on its page and for search engines (docs/15-pre-launch.md, part 45, D-525, D-529). */
class ProductBrandTest extends TestCase
{
    use MakesOrders;

    private function admin(): void
    {
        $admin = Admin::query()->firstWhere('email', 'boss@example.test') ?? Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    private function storeProduct(): Product
    {
        return Product::query()->visible()->whereHas('merchant', fn ($q) => $q->where('is_owner', true))->orderBy('id')->firstOrFail();
    }

    /** @return array{0: array<string, mixed>, 1: string} The product data, and the page without it. */
    private function pageOf(Product $product): array
    {
        $this->app->forgetScopedInstances();
        $html = $this->get('/products/'.$product->id)->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $m));

        return [json_decode($m[1], true, flags: JSON_THROW_ON_ERROR), str_replace($m[0], '', $html)];
    }

    public function test_the_admin_types_a_brand_and_the_page_and_search_engines_show_it(): void
    {
        $product = $this->storeProduct();
        $this->assertArrayNotHasKey('brand', $this->pageOf($product)[0]);

        $this->admin();
        $this->get('/admin/store/products/'.$product->id.'/edit')->assertOk()->assertSee('id="f-brand"', false);
        Livewire::test(ProductForm::class, ['product' => $product])->assertSet('brand', '')
            ->set('weight', '1')->set('brand', '  Russell   Hobbs ')->call('save')->assertHasNoErrors();

        $this->assertSame('Russell Hobbs', $product->fresh()->brand);
        $this->assertSame([null, 'Russell Hobbs'], AdminLog::query()->where('action', 'store_product.update')->latest('id')->first()->changes['الماركة']);
        [$data, $page] = $this->pageOf($product);
        $this->assertSame(['@type' => 'Brand', 'name' => 'Russell Hobbs'], $data['brand']);
        // Above the name, then in the details table (D-529).
        $this->assertMatchesRegularExpression('#الماركة</span><bdi[^>]*>Russell Hobbs</bdi>.*<h1>.*<dt>الماركة</dt><dd><bdi>Russell Hobbs</bdi>#su', $page);

        // Emptying the field takes it away again.
        Livewire::test(ProductForm::class, ['product' => $product->fresh()])->assertSet('brand', 'Russell Hobbs')
            ->set('brand', ' ')->call('save')->assertHasNoErrors();
        $this->assertNull($product->fresh()->brand);
        [$data, $page] = $this->pageOf($product);
        $this->assertArrayNotHasKey('brand', $data);
        $this->assertStringNotContainsString('الماركة', $page);
    }

    public function test_a_brand_longer_than_google_takes_is_refused(): void
    {
        $this->admin();
        Livewire::test(ProductForm::class, ['product' => $this->storeProduct()])
            ->set('weight', '1')->set('brand', str_repeat('a', 71))->call('save')->assertHasErrors(['brand' => 'max']);
    }

    public function test_the_merchant_never_sees_or_changes_the_brand(): void
    {
        $merchant = $this->taxedMerchant();
        $product = $merchant->products()->sole();
        $product->images()->create(['path' => 'products/demo.webp', 'position' => 0]);
        $product->forceFill(['brand' => 'Kenwood'])->save();

        $this->actingAs(Merchant::query()->find($merchant->id)->users()->sole(), 'merchant');
        Livewire::test(ProductForm::class, ['product' => $product->fresh(), 'forMerchant' => true])
            ->assertDontSee('الماركة')->assertSet('brand', '')
            ->set('brand', 'Philips')->set('description', 'وصف جديد')->call('save')->assertHasNoErrors();

        // The merchant's edit waits for review and, once approved, leaves the brand alone.
        $this->admin();
        ProductReview::approveRevision($product->fresh()->pendingRevision()->sole(), Commission::fromInput('percent', '10'));
        $this->assertSame(['وصف جديد', 'Kenwood'], [$product->fresh()->description, $product->fresh()->brand]);
    }

    public function test_products_on_file_get_their_brand_once_from_their_names(): void
    {
        $names = [
            'خلاط يدوي فيليبس سلسلة 5000، 1200 واط' => 'Philips',
            'خلاط يدوي هاندي من نيوتريكوك، 1200 واط' => 'Nutricook',
            'خلاط نوتري بوليت مع أكواب شخصية' => 'Nutribullet',
            'خلاط كينوود 500 واط مع مطحنة' => 'Kenwood',
            'غلاية ماء كهربائية براون ونسا' => 'Braun',
            'مكنسة راسل هوبز الكهربائية' => 'Russell Hobbs',
            'قدر طبخ بغطاء' => null,
        ];
        $products = Product::query()->whereHas('merchant', fn ($q) => $q->where('is_owner', true))->orderBy('id')->take(8)->get()->values();
        foreach (array_keys($names) as $i => $name) {
            $products[$i]->forceFill(['name' => $name])->save();
        }
        // One the owner has already typed, and one of a merchant's.
        $products[7]->forceFill(['name' => 'مروحة فيليبس', 'brand' => 'Philips Domestic'])->save();
        $theirs = $this->taxedMerchant()->products()->sole();
        $theirs->forceFill(['name' => 'قدر كينوود'])->save();

        (require database_path('migrations/2026_12_25_000001_add_brand_to_products.php'))->fillFromNames();

        foreach (array_values($names) as $i => $brand) {
            $this->assertSame($brand, $products[$i]->fresh()->brand, $products[$i]->name);
        }
        $this->assertSame('Philips Domestic', $products[7]->fresh()->brand);
        $this->assertNull($theirs->fresh()->brand);
    }
}
