<?php

namespace Tests\Feature;

use App\Enums\MerchantStatus;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The local-only command for the Wikimedia stand-in photos (D-301, docs/17-redesign.md part 8.3). */
class DesignPhotosCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function product(string $sku, array $paths): Product
    {
        $merchant = Merchant::first() ?? tap(new Merchant([
            'trade_name' => 'متجر الأواني', 'contact_name' => 'سارة', 'phone' => '01051234567', 'email' => 'shop@example.test',
            'cr_number' => '1010123456', 'iban' => 'EG380019000500000000263180002', 'city' => 'القاهرة',
        ]))->forceFill(['status' => MerchantStatus::Approved])->save();

        $product = new Product(['category_id' => Category::first()->id, 'name' => 'قدر', 'description' => 'قدر للتجربة']);
        $product->merchant()->associate($merchant);
        $product->forceFill(['status' => ProductStatus::Approved])->save();
        $product->variants()->create(['sku' => $sku, 'price' => '50.000', 'qty' => 5]);
        foreach ($paths as $position => $path) {
            $product->images()->create(['path' => $path, 'position' => $position]);
        }

        return $product;
    }

    private function manifest(array $entries): void
    {
        foreach ($entries as $entry) {
            Storage::disk('public')->put('design-samples/'.$entry['file'], 'jpg');
        }
        Storage::disk('public')->put('design-samples/manifest.json', json_encode($entries));
    }

    private function paths(Product $product): array
    {
        return $product->images()->pluck('path')->all();
    }

    public function test_it_refuses_outside_local(): void
    {
        $product = $this->product('TF-1', ['demo/art/pot.svg']);
        $this->manifest([['product' => $product->id, 'file' => 'product-1.jpg']]);
        $this->app['env'] = 'staging';

        $this->artisan('design:photos')->assertFailed();
        $this->artisan('design:photos --remove')->assertFailed();

        $this->assertSame(['demo/art/pot.svg'], $this->paths($product));
        Storage::disk('public')->assertExists('design-samples/product-1.jpg');
    }

    public function test_linking_puts_the_photo_first_and_only_once(): void
    {
        $this->app['env'] = 'local';
        $product = $this->product('TF-1', ['demo/art/pot.svg']);
        $this->manifest([['product' => $product->id, 'file' => 'product-1.jpg'], ['product' => 999, 'file' => 'product-9.jpg']]);

        $this->artisan('design:photos')->assertSuccessful();
        $this->artisan('design:photos')->assertSuccessful();

        $this->assertSame(['design-samples/product-1.jpg', 'demo/art/pot.svg'], $this->paths($product));
        $this->assertSame(1, ProductImage::where('path', 'like', 'design-samples/%')->count());
    }

    public function test_removing_touches_only_stand_in_photos(): void
    {
        $this->app['env'] = 'local';
        $drawn = $this->product('TF-1', ['demo/art/pot.svg']);
        $uploaded = $this->product('TF-2', ['products/2/a.jpg', 'products/2/b.jpg']);
        $this->manifest([['product' => $drawn->id, 'file' => 'product-1.jpg'], ['product' => $uploaded->id, 'file' => 'product-2.jpg']]);
        Storage::disk('public')->put('products/2/a.jpg', 'jpg');

        $this->artisan('design:photos')->assertSuccessful();
        $this->artisan('design:photos --remove')->assertSuccessful();

        $this->assertSame(['demo/art/pot.svg'], $this->paths($drawn));
        $this->assertSame(['products/2/a.jpg', 'products/2/b.jpg'], $this->paths($uploaded));
        $this->assertSame([0, 1], $uploaded->images()->pluck('position')->all());
        Storage::disk('public')->assertMissing('design-samples/manifest.json');
        Storage::disk('public')->assertExists('products/2/a.jpg');
    }
}
