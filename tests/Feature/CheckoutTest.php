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
            ->set('phone', '٠١٠ ٥١٢٣-٤٥٦٧')
            ->set('city', 'الجيزة')
            ->set('area', 'الروضة')
            ->set('address', 'شارع ١٢، مبنى ٤')
            // The buyer agrees to the terms (docs/15-pre-launch.md, part 13.4).
            ->set('terms', true);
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
            ->assertSee('أدخل اسمك الكامل.')
            ->assertSee(__('store.checkout.errors.phone'))->assertDontSee('البريد الإلكتروني')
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
            ->assertSet('phone', '01051234567')
            ->assertSet('step', 2)
            ->call('next')
            ->assertSet('step', 3)
            ->assertSee('الدفع عند الاستلام')
            ->call('confirm')
            ->assertRedirect('/checkout/done');

        $this->assertSame([], $cart->lines());
        $order = Order::query()->with('merchantOrders.items')->sole();
        $this->assertSame(1001, $order->number);
        // Giza's shipping 50.00 (docs/14-egypt.md, part 5). A guest's order has no email (D-522).
        $this->assertSame('367.000', $order->total);
        $this->assertSame([null, 'الجيزة'], [$order->email, $order->city]);
        $this->assertSame('cod', $order->payment_method->value);
        $this->assertSame('شارع 12، مبنى 4', $order->address);
        $item = $order->merchantOrders->first()->items->first();
        $this->assertSame('قدر طبخ بغطاء', $item->product_name);
        $this->assertSame('149.000', $item->unit_price);
        // The stock is taken when the order is placed (D-123).
        $this->assertSame(10, ProductVariant::query()->where('sku', 'TF-001')->value('qty'));

        $this->get('/checkout/done')->assertOk()->assertSee('استلمنا طلبك')->assertSee('1001')->assertSee('367.00')
            ->assertSee(__('store.done.confirm_guest'))->assertDontSee('نرسل إليك رسالة');
    }

    public function test_a_closed_governorate_is_refused(): void
    {
        app(Cart::class)->set('TF-001', 1);
        // Only open governorates are offered (docs/14-egypt.md, part 5); Luxor is closed in the demo data.
        $this->fill(Livewire::test(Checkout::class))->assertSee('الجيزة')->assertDontSee('الأقصر')
            ->set('city', 'الأقصر')->call('next')->assertHasErrors('city')->assertSet('step', 1);
    }

    public function test_shipping_shows_once_a_governorate_is_chosen_and_counts_once_per_merchant(): void
    {
        app(Cart::class)->set('TF-001', 1);
        // Before a governorate, the checkout summary asks for one (docs/15-pre-launch.md, part 19).
        Livewire::test(Checkout::class)->assertSee('اختر المحافظة لحساب الشحن')->assertDontSee(__('store.cart.shipping_later'))
            ->set('city', 'الإسكندرية')->assertDontSee('اختر المحافظة لحساب الشحن')->assertSee('65.00');
    }

    public function test_the_cart_still_says_shipping_is_worked_out_at_checkout(): void
    {
        app(Cart::class)->set('TF-001', 1);
        $this->get('/cart')->assertSee('يُحسب في صفحة الدفع حسب المحافظة')->assertDontSee('اختر المحافظة لحساب الشحن');
    }

    public function test_card_is_refused_while_only_cash_on_delivery_is_on(): void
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
        $test->call('confirm')->assertNoRedirect()->assertSee('تغيّر السعر: قدر طبخ بغطاء')->assertSee('159.00');
        $this->assertSame(0, Order::query()->count());

        $test->call('confirm')->assertRedirect('/checkout/done');
        $this->assertSame('209.000', Order::query()->sole()->total);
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
