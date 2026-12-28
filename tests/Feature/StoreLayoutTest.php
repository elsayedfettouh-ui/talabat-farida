<?php

namespace Tests\Feature;

use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** What the layout review of the store needs in its pages and styles (docs/15-pre-launch.md, part 55, D-542). */
class StoreLayoutTest extends TestCase
{
    use MakesOrders;

    public function test_cancel_has_its_own_space_under_the_other_buttons(): void
    {
        $this->placeOrder(['TF-001' => 1]);

        $this->get('/track/1001')->assertOk()
            ->assertSeeInOrder(['class="co-acts"', 'class="co-cancel"', 'إلغاء الطلب'], false);
    }

    /** One shipment: "products" is the title of the products, never of the steps above them. */
    public function test_the_products_heading_follows_the_steps(): void
    {
        $this->placeOrder(['TF-001' => 1]);

        $this->get('/track/1001')->assertSeeInOrder(['<ol class="tl">', '</ol>', '<h2>المنتجات</h2>', 'قدر طبخ بغطاء'], false);
        $this->get('/checkout/done')->assertDontSee('<ol class="tl">', false)->assertSee('<h2>المنتجات</h2>', false);
    }

    /** A total with a long name wraps, and a coupon's amount is never dark on dark. */
    public function test_the_totals_box_keeps_its_rules(): void
    {
        $css = (string) file_get_contents(resource_path('css/storefront.css'));

        $this->assertDoesNotMatchRegularExpression('~sumbox dt[^}]*nowrap~', $css);
        $this->assertStringContainsString('.store dd.disc, .store dd.disc .price { background: none;', $css);
        $this->assertStringContainsString('.store .btn { text-align: center; }', $css);
    }
}
