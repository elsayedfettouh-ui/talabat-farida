<?php

namespace Tests\Feature;

use App\Cart\Cart;
use App\Catalog\Catalog;
use App\Catalog\MockCatalog;
use App\Livewire\Checkout;
use App\Orders\OrderStore;
use Livewire\Livewire;
use Tests\TestCase;

/** Checkout rules from docs/05-storefront.md, part 6. */
class CheckoutTest extends TestCase
{
    private function catalog(array $changes = []): void
    {
        $data = require resource_path('mock/catalog.php');
        $data['products'] = array_map(fn ($p) => array_merge($p, $changes[$p['sku']] ?? []), $data['products']);
        $path = tempnam(sys_get_temp_dir(), 'catalog').'.php';
        file_put_contents($path, '<?php return '.var_export($data, true).';');
        $this->app->instance(Catalog::class, new MockCatalog($path));
    }

    private function fill($test)
    {
        return $test->set('name', 'سارة أحمد')
            ->set('phone', '٠٥٥ ١٢٣-٤٥٦٧')
            ->set('city', 'جدة')
            ->set('area', 'الروضة')
            ->set('address', 'شارع ١٢، مبنى ٤');
    }

    public function test_empty_or_blocked_cart_goes_back_to_cart(): void
    {
        $this->get('/checkout')->assertRedirect('/cart');

        $this->catalog(['TF-001' => ['qty' => 0]]);
        app(Cart::class)->set('TF-001', 1);
        $this->get('/checkout')->assertRedirect('/cart');
    }

    public function test_done_without_order_goes_home(): void
    {
        $this->get('/checkout/done')->assertRedirect('/');
    }

    public function test_details_are_checked_on_the_server(): void
    {
        $this->catalog();
        app(Cart::class)->set('TF-001', 1);

        Livewire::test(Checkout::class)
            ->set('name', 'سا')
            ->set('phone', '12ab')
            ->call('next')
            ->assertHasErrors(['name', 'phone', 'city', 'area', 'address'])
            ->assertSee('اكتب اسمك الكامل.')
            ->assertSee('اكتب رقم جوال صحيح بالأرقام فقط.')
            ->assertSet('step', 1)
            ->call('goTo', 3)
            ->assertSet('step', 1);
    }

    public function test_full_checkout_places_order_and_empties_cart(): void
    {
        $this->catalog();
        $cart = app(Cart::class);
        $cart->set('TF-001', 2);
        $cart->set('TF-011', 1);

        $this->fill(Livewire::test(Checkout::class))
            ->call('next')
            ->assertHasNoErrors()
            ->assertSet('phone', '0551234567')
            ->assertSet('step', 2)
            ->set('pay', 'bank')
            ->call('next')
            ->assertSet('step', 3)
            ->assertSee('تحويل بنكي')
            ->call('confirm')
            ->assertRedirect('/checkout/done');

        $this->assertSame([], $cart->lines());
        $order = app(OrderStore::class)->last();
        $this->assertSame('1001', $order->no);
        $this->assertSame('317.00', $order->total());
        $this->assertSame('قدر طبخ بغطاء', $order->lines[0]['name']);
        $this->assertSame('149.00', $order->lines[0]['price']);
        $this->assertSame('شارع 12، مبنى 4', $order->customer['address']);

        $this->get('/checkout/done')->assertOk()->assertSee('وصلنا طلبك')->assertSee('1001')->assertSee('317.00');
    }

    public function test_unknown_payment_is_refused(): void
    {
        $this->catalog();
        app(Cart::class)->set('TF-001', 1);

        $this->fill(Livewire::test(Checkout::class))
            ->call('next')
            ->set('pay', 'crypto')
            ->call('next')
            ->assertHasErrors('pay')
            ->assertSet('step', 2);
    }

    public function test_price_change_at_confirm_asks_again(): void
    {
        $this->catalog();
        $cart = app(Cart::class);
        $cart->set('TF-001', 1);
        $cart->seen('TF-001', '149.00');

        $test = $this->fill(Livewire::test(Checkout::class))->call('next')->call('next');

        $this->catalog(['TF-001' => ['price' => '159.00']]);
        $test->call('confirm')->assertNoRedirect()->assertSee('تغير سعر: قدر طبخ بغطاء')->assertSee('159.00');
        $this->assertNull(app(OrderStore::class)->last());

        $test->call('confirm')->assertRedirect('/checkout/done');
        $this->assertSame('159.00', app(OrderStore::class)->last()->total());
    }

    public function test_stock_gone_at_confirm_goes_back_to_cart(): void
    {
        $this->catalog();
        app(Cart::class)->set('TF-001', 1);
        $test = $this->fill(Livewire::test(Checkout::class))->call('next')->call('next');

        $this->catalog(['TF-001' => ['qty' => 0]]);
        $test->call('confirm')->assertRedirect('/cart');
        $this->assertNull(app(OrderStore::class)->last());
    }
}
