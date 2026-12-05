<?php

namespace Tests\Feature;

use App\Cart\Cart;
use App\Livewire\Checkout;
use App\Models\Order;
use App\Models\ProductVariant;
use Livewire\Livewire;
use Tests\TestCase;

/** Checkout rules (docs/05-storefront.md, part 6) placing real orders (docs/06-orders.md, part 5). */
class CheckoutTest extends TestCase
{
    /** Change a demo variant in the database, as the merchant or admin would. */
    private function variant(string $sku, array $changes): void
    {
        ProductVariant::query()->where('sku', $sku)->update($changes);
        $this->app->forgetScopedInstances();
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

        $this->variant('TF-001', ['qty' => 0]);
        app(Cart::class)->set('TF-001', 1);
        $this->get('/checkout')->assertRedirect('/cart');
    }

    public function test_done_without_order_goes_home(): void
    {
        $this->get('/checkout/done')->assertRedirect('/');
    }

    public function test_details_are_checked_on_the_server(): void
    {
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
        $cart = app(Cart::class);
        $cart->set('TF-001', 2);
        $cart->set('TF-011', 1);

        $this->fill(Livewire::test(Checkout::class))
            ->call('next')
            ->assertHasNoErrors()
            ->assertSet('phone', '0551234567')
            ->assertSet('step', 2)
            ->call('next')
            ->assertSet('step', 3)
            ->assertSee('الدفع عند الاستلام')
            ->call('confirm')
            ->assertRedirect('/checkout/done');

        $this->assertSame([], $cart->lines());
        $order = Order::query()->with('merchantOrders.items')->sole();
        $this->assertSame(1001, $order->number);
        $this->assertSame('317.000', $order->total);
        $this->assertSame('cod', $order->payment_method->value);
        $this->assertSame('شارع 12، مبنى 4', $order->address);
        $item = $order->merchantOrders->first()->items->first();
        $this->assertSame('قدر طبخ بغطاء', $item->product_name);
        $this->assertSame('149.000', $item->unit_price);
        // The stock is taken when the order is placed (D-123).
        $this->assertSame(10, ProductVariant::query()->where('sku', 'TF-001')->value('qty'));

        $this->get('/checkout/done')->assertOk()->assertSee('وصلنا طلبك')->assertSee('1001')->assertSee('317.00');
    }

    public function test_card_and_bank_are_refused_until_section_07(): void
    {
        app(Cart::class)->set('TF-001', 1);

        foreach (['bank', 'card', 'crypto'] as $pay) {
            $this->fill(Livewire::test(Checkout::class))
                ->call('next')
                ->set('pay', $pay)
                ->call('next')
                ->assertHasErrors('pay')
                ->assertSet('step', 2);
        }
    }

    public function test_price_change_at_confirm_asks_again(): void
    {
        $cart = app(Cart::class);
        $cart->set('TF-001', 1);
        $cart->seen('TF-001', '149.00');

        $test = $this->fill(Livewire::test(Checkout::class))->call('next')->call('next');

        $this->variant('TF-001', ['price' => '159.00']);
        $test->call('confirm')->assertNoRedirect()->assertSee('تغير سعر: قدر طبخ بغطاء')->assertSee('159.00');
        $this->assertSame(0, Order::query()->count());

        $test->call('confirm')->assertRedirect('/checkout/done');
        $this->assertSame('159.000', Order::query()->sole()->total);
    }

    public function test_stock_gone_at_confirm_goes_back_to_cart(): void
    {
        app(Cart::class)->set('TF-001', 1);
        $test = $this->fill(Livewire::test(Checkout::class))->call('next')->call('next');

        $this->variant('TF-001', ['qty' => 0]);
        $test->call('confirm')->assertRedirect('/cart');
        $this->assertSame(0, Order::query()->count());
    }
}
