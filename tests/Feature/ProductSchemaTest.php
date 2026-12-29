<?php

namespace Tests\Feature;

use App\Models\Governorate;
use App\Models\Product;
use App\Models\Setting;
use App\Orders\FreeShipping;
use App\Orders\ShippingRates;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** Product data for search engines on the product page (docs/15-pre-launch.md, parts 27, 49 and 57; D-441 to D-443, D-534, D-537, D-544). */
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
        ], array_diff_key($data['offers'], ['hasMerchantReturnPolicy' => 1, 'shippingDetails' => 1]));
        $this->assertArrayNotHasKey('brand', $data);
    }

    public function test_a_product_out_of_stock_says_so(): void
    {
        $product = Product::first();
        $product->variants()->update(['qty' => 0]);

        $this->assertSame('https://schema.org/OutOfStock', $this->schema('/products/'.$product->id)['offers']['availability']);
    }

    /** The first product in three colours: red ran out, blue and green are in stock. */
    private function colours(): Product
    {
        $product = Product::first();
        $product->update(['has_variants' => true]);
        $color = $product->options()->create(['name' => 'اللون', 'position' => 1]);
        $product->variants()->delete();
        foreach ([['TF-001-R', '149.00', 0, 'أحمر'], ['TF-001 B', '199.00', 2, 'أزرق'], ['TF-001-G', '179.00', 1, 'أخضر']] as [$sku, $price, $qty, $value]) {
            $product->variants()->create(['sku' => $sku, 'price' => $price, 'qty' => $qty, 'option_value1_id' => $color->values()->create(['value' => $value])->id]);
        }

        return $product;
    }

    public function test_a_product_with_choices_is_a_group_with_an_offer_for_each(): void
    {
        $product = $this->colours();
        $url = url('/products/'.$product->id);
        $data = $this->schema('/products/'.$product->id);

        $this->assertSame(['ProductGroup', (string) $product->id, $product->name, $url], [$data['@type'], $data['productGroupID'], $data['name'], $data['url']]);
        $this->assertArrayNotHasKey('offers', $data);
        $this->assertArrayNotHasKey('sku', $data);
        $this->assertSame([
            ['Product', $product->name.' - أحمر', 'TF-001-R', 'Offer', '149.00', 'EGP', 'https://schema.org/OutOfStock', $url.'?sku=TF-001-R'],
            ['Product', $product->name.' - أزرق', 'TF-001 B', 'Offer', '199.00', 'EGP', 'https://schema.org/InStock', $url.'?sku=TF-001+B'],
            ['Product', $product->name.' - أخضر', 'TF-001-G', 'Offer', '179.00', 'EGP', 'https://schema.org/InStock', $url.'?sku=TF-001-G'],
        ], array_map(fn (array $v) => [$v['@type'], $v['name'], $v['sku'], $v['offers']['@type'], $v['offers']['price'], $v['offers']['priceCurrency'], $v['offers']['availability'], $v['offers']['url']], $data['hasVariant']));
        foreach ($data['hasVariant'] as $variant) {
            $this->assertSame([$data['image'], $data['description']], [$variant['image'], $variant['description']]);
        }
    }

    public function test_the_address_of_a_choice_opens_the_page_on_it(): void
    {
        $data = $this->schema('/products/'.$this->colours()->id);

        foreach ($data['hasVariant'] as $variant) {
            $page = $this->get($variant['offers']['url'])->assertOk()
                ->assertSee('<span x-text="sel ? sel.price : \'—\'">'.$variant['offers']['price'].'</span>', false)
                ->assertSee('<link rel="canonical" href="'.$data['url'].'">', false);
            $this->assertSame($variant['offers']['availability'] === 'https://schema.org/InStock', str_contains($page->getContent(), '<p class="stock"'));
            // The same data whichever choice is open.
            $this->assertSame($data, $this->schema($variant['offers']['url']));
        }
    }

    public function test_every_choice_has_the_returns_and_its_own_shipping(): void
    {
        $this->governorates();
        $product = $this->colours();
        $product->forceFill(['weight' => '3.200', 'length' => null, 'width' => null, 'height' => null])->save();
        Setting::write(FreeShipping::KEY, '199.000');

        $offers = array_column($this->schema('/products/'.$product->id)['hasVariant'], 'offers');
        $this->assertSame([14, 14, 14], array_map(fn (array $o) => $o['hasMerchantReturnPolicy']['merchantReturnDays'], $offers));
        // The blue one reaches the free shipping amount on its own.
        $this->assertSame([
            ['@type' => 'MonetaryAmount', 'maxValue' => '167.00', 'currency' => 'EGP'],
            ['@type' => 'MonetaryAmount', 'value' => '0', 'currency' => 'EGP'],
            ['@type' => 'MonetaryAmount', 'maxValue' => '167.00', 'currency' => 'EGP'],
        ], array_map(fn (array $o) => $o['shippingDetails']['shippingRate'], $offers));
        foreach ($offers as $offer) {
            $this->assertSame([2, 6], [$offer['shippingDetails']['deliveryTime']['transitTime']['minValue'], $offer['shippingDetails']['deliveryTime']['transitTime']['maxValue']]);
        }
    }

    public function test_the_choices_on_an_english_page_are_in_english(): void
    {
        $product = $this->colours();
        $product->forceFill(['name_en' => 'Cooking pot', 'options_en' => ['أحمر' => 'Red', 'أزرق' => 'Blue', 'أخضر' => 'Green']])->save();

        $data = $this->schema('/en/products/'.$product->id);
        $this->assertSame(['Cooking pot - Red', 'Cooking pot - Blue', 'Cooking pot - Green'], array_column($data['hasVariant'], 'name'));
        $this->assertSame(url('/en/products/'.$product->id).'?sku=TF-001-R', $data['hasVariant'][0]['offers']['url']);
    }

    /** Two open governorates and a closed one, by the kilogram. */
    private function governorates(string $far = '4 إلى 7 أيام'): void
    {
        Governorate::query()->update(['is_active' => false]);
        Setting::write(ShippingRates::BASE_KG, '1');
        foreach ([['القريبة', '100.00', '5.00', '٢ إلى ٤ أيام', true], ['البعيدة', '137.00', '10.00', $far, true], ['المقفولة', '500.00', '50.00', '30 يوم', false]] as [$name, $fee, $extra, $days, $open]) {
            Governorate::query()->create(['name' => $name, 'shipping_fee' => $fee, 'extra_kg_fee' => $extra, 'delivery_days' => $days, 'is_active' => $open, 'sort_order' => 1]);
        }
    }

    public function test_an_offer_has_the_returns_of_the_returns_page(): void
    {
        $this->assertSame([
            '@type' => 'MerchantReturnPolicy', 'applicableCountry' => 'EG',
            'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow', 'merchantReturnDays' => 14,
            'returnMethod' => 'https://schema.org/ReturnByMail', 'returnFees' => 'https://schema.org/ReturnFeesCustomerResponsibility',
        ], $this->schema('/products/'.Product::first()->id)['offers']['hasMerchantReturnPolicy']);
    }

    public function test_the_shipping_is_the_highest_a_buyer_can_meet(): void
    {
        $this->governorates();
        $product = Product::first();
        $product->forceFill(['weight' => '3.200', 'length' => null, 'width' => null, 'height' => null])->save();

        // 137 for the first kilogram and 10 for each of the three above it, a part counted whole.
        $this->assertSame([
            '@type' => 'OfferShippingDetails',
            'shippingRate' => ['@type' => 'MonetaryAmount', 'maxValue' => '167.00', 'currency' => 'EGP'],
            'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'EG'],
            // "2 to 7 days" from the order: up to a day of packing, then 2 to 6 on the road.
            'deliveryTime' => [
                '@type' => 'ShippingDeliveryTime',
                'handlingTime' => ['@type' => 'QuantitativeValue', 'minValue' => 0, 'maxValue' => 1, 'unitCode' => 'DAY'],
                'transitTime' => ['@type' => 'QuantitativeValue', 'minValue' => 2, 'maxValue' => 6, 'unitCode' => 'DAY'],
            ],
        ], $this->schema('/products/'.$product->id)['offers']['shippingDetails']);
    }

    public function test_packing_and_the_road_never_pass_the_time_in_the_store(): void
    {
        $this->governorates();
        $url = '/products/'.Product::first()->id;

        foreach (['3 أيام' => [2, 2], 'يوم 1' => [0, 0], '2 إلى 3 أيام' => [2, 2], '5 إلى 8 أيام' => [5, 7]] as $written => $road) {
            Governorate::query()->update(['delivery_days' => $written]);
            $time = $this->schema($url)['offers']['shippingDetails']['deliveryTime'];
            $this->assertSame($road, [$time['transitTime']['minValue'], $time['transitTime']['maxValue']], $written);
            $this->assertSame([0, 1], [$time['handlingTime']['minValue'], $time['handlingTime']['maxValue']], $written);
        }
    }

    public function test_a_product_that_ships_free_on_its_own_says_so(): void
    {
        $this->governorates();
        $url = '/products/'.Product::first()->id;
        Setting::write(FreeShipping::KEY, '149.000');
        $this->assertSame(['@type' => 'MonetaryAmount', 'value' => '0', 'currency' => 'EGP'], $this->schema($url)['offers']['shippingDetails']['shippingRate']);

        Setting::write(FreeShipping::KEY, '149.010');
        $this->assertArrayHasKey('maxValue', $this->schema($url)['offers']['shippingDetails']['shippingRate']);
    }

    public function test_a_time_that_is_not_in_days_is_left_out(): void
    {
        $url = '/products/'.Product::first()->id;
        $this->governorates('48 ساعة');
        $this->assertSame(3, $this->schema($url)['offers']['shippingDetails']['deliveryTime']['transitTime']['maxValue']);

        Governorate::query()->update(['delivery_days' => null]);
        $offer = $this->schema($url)['offers'];
        $this->assertArrayNotHasKey('shippingDetails', $offer);
        $this->assertArrayHasKey('hasMerchantReturnPolicy', $offer);
    }

    public function test_a_merchant_with_its_own_prices_and_tax(): void
    {
        $this->governorates();
        $merchant = $this->taxedMerchant();
        $product = $merchant->products()->firstOrFail();
        $product->forceFill(['weight' => '1.000', 'length' => null, 'width' => null, 'height' => null])->save();
        [$near, $far] = [Governorate::openNamed('القريبة'), Governorate::openNamed('البعيدة')];
        $merchant->shippingRates()->create(['governorate_id' => $near->id, 'shipping_fee' => '200.00', 'extra_kg_fee' => '0.00', 'delivery_days' => 'يوم 1', 'is_active' => true]);
        $merchant->shippingRates()->create(['governorate_id' => $far->id, 'shipping_fee' => '900.00', 'extra_kg_fee' => '0.00', 'delivery_days' => '9 أيام', 'is_active' => false]);

        // It does not deliver to the far one; 200 with 14% tax.
        $shipping = $this->schema('/products/'.$product->id)['offers']['shippingDetails'];
        $this->assertSame('228.00', $shipping['shippingRate']['maxValue']);
        $this->assertSame([0, 0], [$shipping['deliveryTime']['transitTime']['minValue'], $shipping['deliveryTime']['transitTime']['maxValue']]);

        // Never above the super admin's limit.
        Setting::write(ShippingRates::MAX_FEE, '150.000');
        $this->assertSame('171.00', $this->schema('/products/'.$product->id)['offers']['shippingDetails']['shippingRate']['maxValue']);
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
