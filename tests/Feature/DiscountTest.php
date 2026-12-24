<?php

namespace Tests\Feature;

use App\Models\Merchant;
use App\Models\Product;
use App\Models\ProductVariant;
use Tests\TestCase;

/**
 * The price before the discount in the store (docs/15-pre-launch.md, part 2, D-242 to D-244):
 * struck through on the card and the product page with a "خصم 20%" badge, with tax like the price.
 */
class DiscountTest extends TestCase
{
    private function discounted(string $price, ?string $was): Product
    {
        $variant = ProductVariant::query()->orderBy('id')->firstOrFail();
        $variant->forceFill(['price' => $price, 'compare_at_price' => $was])->save();

        return $variant->product;
    }

    public function test_the_card_and_the_product_page_show_the_old_price_and_the_badge(): void
    {
        $product = $this->discounted('120.000', '150.000');
        $category = $product->category->slug;

        $this->get('/c/'.$category)->assertOk()
            // The badge sits beside the old price, not on the photo (D-514).
            ->assertSeeInOrder(['120.00', 'class="was"', '150.00', '</del>', 'خصم 20%', '-20%'], false);

        $this->get('/products/'.$product->id)->assertOk()
            ->assertSee('class="was"', false)
            ->assertSee('150.00')
            ->assertSee('خصم 20%')
            ->assertSee(__('store.was'));
    }

    public function test_a_taxed_merchant_shows_the_old_price_with_tax(): void
    {
        $product = $this->discounted('120.000', '150.000');
        Merchant::query()->whereKey($product->merchant_id)->update(['tax_enabled' => true]);

        // 120 + 14% = 136.80, and 150 + 14% = 171.00. The percent stays 20.
        $this->get('/products/'.$product->id)->assertOk()
            ->assertSeeInOrder(['136.80', '171.00'])
            ->assertSee('خصم 20%');
    }

    public function test_the_percent_is_rounded_down(): void
    {
        // (150 - 119) / 150 = 20.67%, shown as 20.
        $product = $this->discounted('119.000', '150.000');

        $this->get('/products/'.$product->id)->assertOk()->assertSee('خصم 20%')->assertDontSee('خصم 21%');
    }

    public function test_under_one_percent_shows_the_old_price_without_a_badge(): void
    {
        $product = $this->discounted('99.500', '100.000');

        $this->get('/products/'.$product->id)->assertOk()
            ->assertSee('100.00')
            ->assertDontSee('خصم 0%');
        $this->get('/c/'.$product->category->slug)->assertOk()->assertDontSee('class="disc', false);
    }

    public function test_a_product_without_an_old_price_looks_as_before(): void
    {
        $product = $this->discounted('120.000', null);

        $this->get('/c/'.$product->category->slug)->assertOk()->assertDontSee('class="was"', false)->assertDontSee('class="disc', false);
        $page = $this->get('/products/'.$product->id)->assertOk()->assertSee('120.00');
        // The page keeps hidden placeholders for variants; they carry no number.
        $this->assertStringNotContainsString('خصم', strip_tags(preg_replace('#<(del|span)[^>]*display:none[^>]*>.*?</\1>#s', '', $page->getContent())));
    }
}
