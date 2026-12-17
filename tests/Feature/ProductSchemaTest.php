<?php

namespace Tests\Feature;

use App\Models\Product;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** Product data for search engines on the product page (docs/15-pre-launch.md, part 27; D-441 to D-443). */
class ProductSchemaTest extends TestCase
{
    use MakesOrders;

    /** @return array<string, mixed> The page's product data, read as JSON. */
    private function schema(string $url): array
    {
        $html = $this->followingRedirects()->get($url)->assertOk()->getContent();
        $this->assertSame(1, preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $m), 'one product script');

        return json_decode($m[1][0], true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_a_product_has_its_offer_in_pounds(): void
    {
        $product = Product::first();
        $data = $this->schema('/products/'.$product->id);

        $this->assertSame(['https://schema.org', 'Product', 'TF-001'], [$data['@context'], $data['@type'], $data['sku']]);
        $this->assertSame($product->name, $data['name']);
        $this->assertSame(url('/products/'.$product->id), $data['url']);
        $this->assertStringStartsWith('http', $data['image']);
        $this->assertSame([
            '@type' => 'Offer', 'price' => '149.00', 'priceCurrency' => 'EGP',
            'availability' => 'https://schema.org/InStock', 'url' => url('/products/'.$product->id),
        ], $data['offers']);
        $this->assertArrayNotHasKey('brand', $data);
    }

    public function test_a_product_out_of_stock_says_so(): void
    {
        $product = Product::first();
        $product->variants()->update(['qty' => 0]);

        $this->assertSame('https://schema.org/OutOfStock', $this->schema('/products/'.$product->id)['offers']['availability']);
    }

    public function test_a_product_with_choices_gives_its_lowest_and_highest_price(): void
    {
        $product = Product::first();
        $product->update(['has_variants' => true]);
        $color = $product->options()->create(['name' => 'اللون', 'position' => 1]);
        $product->variants()->delete();
        $product->variants()->create(['sku' => 'TF-001-R', 'price' => '149.00', 'qty' => 0, 'option_value1_id' => $color->values()->create(['value' => 'أحمر'])->id]);
        $product->variants()->create(['sku' => 'TF-001-B', 'price' => '199.00', 'qty' => 2, 'option_value1_id' => $color->values()->create(['value' => 'أزرق'])->id]);
        $product->variants()->create(['sku' => 'TF-001-G', 'price' => '179.00', 'qty' => 1, 'option_value1_id' => $color->values()->create(['value' => 'أخضر'])->id]);

        $this->assertSame([
            '@type' => 'AggregateOffer', 'lowPrice' => '149.00', 'highPrice' => '199.00', 'offerCount' => 3,
            'priceCurrency' => 'EGP', 'availability' => 'https://schema.org/InStock',
        ], $this->schema('/products/'.$product->id)['offers']);
    }

    public function test_the_merchant_is_never_named(): void
    {
        $this->taxedMerchant();
        $html = $this->followingRedirects()->get('/products/'.Product::query()->whereHas('variants', fn ($q) => $q->where('sku', 'TF-POT'))->value('id'))->assertOk()->getContent();
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $m);

        $this->assertStringNotContainsString('بيت القدور', $m[1]);
        $this->assertSame('169.86', json_decode($m[1], true)['offers']['price'] ?? null, 'the price with 14% tax, as on the page');
    }

    public function test_a_script_tag_in_the_name_cannot_close_the_script(): void
    {
        $product = Product::first();
        $product->forceFill(['name' => 'قدر </script><b>x</b>'])->save();

        $this->assertSame('قدر </script><b>x</b>', $this->schema('/products/'.$product->id)['name']);
    }
}
