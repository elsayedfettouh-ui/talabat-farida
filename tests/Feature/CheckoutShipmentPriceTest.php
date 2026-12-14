<?php

namespace Tests\Feature;

use App\Cart\Cart;
use App\Livewire\Checkout;
use App\Support\Currency;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** Each shipment's shipping in the checkout summary shows the currency (docs/17-redesign.md, part 11, C6). */
class CheckoutShipmentPriceTest extends TestCase
{
    use MakesOrders;

    public function test_each_shipment_line_shows_the_shipping_with_the_currency(): void
    {
        $this->taxedMerchant();
        $cart = app(Cart::class);
        $cart->set('TF-001', 1);
        $cart->set('TF-POT', 1);

        $html = Livewire::test(Checkout::class)->set('city', 'الإسكندرية')->html();

        preg_match_all('~<p class="small muted shiphead">(.*?)</p>~s', $html, $lines);
        $this->assertCount(2, $lines[1]);
        foreach ($lines[1] as $line) {
            $this->assertStringContainsString('class="price num"', $line);
            $this->assertStringContainsString(Currency::symbol(), $line);
        }
    }
}
