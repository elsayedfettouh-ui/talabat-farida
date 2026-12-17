<?php

namespace Tests\Feature;

use App\Models\Product;
use Tests\TestCase;

/**
 * The add bar on phones (docs/15-pre-launch.md, part 25; D-431 to D-437). When it shows is decided in the browser
 * (the page's button off screen, the cookie bar answered, 760px or less); here, that it is on the page with the right price.
 */
class StickyBuyBarTest extends TestCase
{
    private function bar(string $html): string
    {
        $this->assertSame(1, preg_match('/<div class="buybar".*?<\/div>/s', $html, $m), 'the page has the bar');

        return $m[0];
    }

    public function test_a_product_in_stock_has_the_bar_with_its_price_and_button(): void
    {
        $product = Product::first();
        $bar = $this->bar($this->get('/products/'.$product->id)->assertOk()->getContent());

        $this->assertStringContainsString('149.00', $bar);
        $this->assertStringContainsString('ج.م', $bar);
        $this->assertStringContainsString(__('store.card.add'), $bar);
        $this->assertStringContainsString('barAdd()', $bar, 'the button adds one piece, or goes up to the choices');
    }

    public function test_a_product_out_of_stock_has_no_bar(): void
    {
        $product = Product::first();
        $product->variants()->update(['qty' => 0]);

        $html = $this->get('/products/'.$product->id)->assertOk()->getContent();
        $this->assertStringNotContainsString('class="buybar"', $html);
    }

    public function test_a_product_with_choices_shows_the_chosen_price(): void
    {
        $product = Product::first();
        $product->update(['has_variants' => true]);
        $color = $product->options()->create(['name' => 'اللون', 'position' => 1]);
        $red = $color->values()->create(['value' => 'أحمر']);
        $blue = $color->values()->create(['value' => 'أزرق']);
        $product->variants()->delete();
        $product->variants()->create(['sku' => 'TF-001-R', 'price' => '149.00', 'qty' => 3, 'option_value1_id' => $red->id]);
        $product->variants()->create(['sku' => 'TF-001-B', 'price' => '199.00', 'qty' => 2, 'option_value1_id' => $blue->id]);

        $bar = $this->bar($this->get('/products/'.$product->id.'?sku=TF-001-B')->assertOk()->getContent());
        $this->assertStringContainsString('199.00', $bar);
        $this->assertStringContainsString('sel.price', $bar, 'the price follows the choice above');
    }
}
