<?php

namespace Tests\Feature;

use App\Content\Content;
use App\Models\Product;
use Tests\TestCase;

/** Payment, shipping and returns under the buy button, in existing words (docs/17-redesign.md, part 10, F16); shipping by governorate since docs/15-pre-launch.md, part 24. */
class ProductPageAssureTest extends TestCase
{
    public function test_the_product_page_shows_payment_shipping_and_returns(): void
    {
        $cod = Content::services()[1];
        $returns = Content::services()[2];

        $this->get('/products/'.Product::first()->id)->assertOk()
            ->assertSee('class="assure"', false)
            ->assertSeeInOrder([__('store.card.add'), $cod[0], $cod[1], __('store.ship_estimate.label'), __('store.ship_estimate.choose'), $returns[0], $returns[1]]);
    }

    public function test_an_out_of_stock_product_keeps_the_lines(): void
    {
        $product = Product::first();
        $product->variants()->update(['qty' => 0]);

        $this->get('/products/'.$product->id)->assertOk()
            ->assertSee(__('store.product.out_of_stock'))
            ->assertSee('class="assure"', false);
    }
}
