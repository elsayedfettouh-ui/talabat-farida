<?php

namespace Tests\Feature;

use App\Cart\Cart;
use App\Enums\MerchantOrderStatus as S;
use App\Livewire\Admin\Settings;
use App\Livewire\Checkout;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Coupon;
use App\Models\Merchant;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Models\Setting;
use App\Orders\FreeShipping;
use App\Orders\SalesReport;
use App\Orders\Transitions;
use App\Payments\Payouts;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/**
 * Free shipping above an amount (docs/15-pre-launch.md, part 23; D-416 to D-423).
 * The store's pot TF-001 is 149.00 without tax; the merchant's TF-POT is 169.86 with 14% tax, so both
 * come to 318.86. Shipping to Giza is 50.00 a shipment, and 57.00 with tax on the merchant's.
 */
class FreeShippingTest extends TestCase
{
    use MakesOrders;

    private function freeFrom(?string $amount): void
    {
        Setting::write(FreeShipping::KEY, $amount);
    }

    private function admin(): Admin
    {
        $admin = Admin::query()->firstWhere('email', 'boss@example.test') ?? Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $admin;
    }

    public function test_without_an_amount_shipping_is_charged_and_nothing_is_shown(): void
    {
        $this->fakeMail();
        $this->taxedMerchant();
        app(Cart::class)->set('TF-001', 1);
        $this->get('/cart')->assertOk()->assertDontSee('شحن مجاني')->assertDontSee('وتحصل على شحن مجاني');

        $order = $this->placeOrder(['TF-001' => 1, 'TF-POT' => 1]);
        $this->assertSame(['50.000', '50.000'], $order->merchantOrders->pluck('shipping_fee')->all());
        $this->assertSame(['0.000', '0.000'], $order->merchantOrders->pluck('shipping_waived')->all());
        $this->assertSame('425.860', $order->total);
    }

    public function test_an_order_at_or_above_the_amount_ships_free_in_every_shipment(): void
    {
        $this->fakeMail();
        $this->taxedMerchant();
        $this->freeFrom('318.860');

        $order = $this->placeOrder(['TF-001' => 1, 'TF-POT' => 1]);
        [$own, $pot] = $order->merchantOrders->all();
        $this->assertSame(['0.000', '0.000', '50.000'], [$pot->shipping_fee, $pot->shipping_tax, $pot->shipping_waived], 'no shipping and no tax on it');
        $this->assertSame(['0.000', '50.000'], [$own->shipping_fee, $own->shipping_waived]);
        $this->assertSame(['0.000', '318.860'], [$order->shipping_total, $order->total]);
        $this->assertTrue($order->fresh()->shipsFree());

        $this->get('/checkout/done')->assertOk()->assertSee('مجاني')->assertSee('318.86');
        $this->get('/orders/'.$order->number.'/print')->assertOk()->assertSee('مجاني');

        // The merchant sees it free for the buyer, and that the store pays it.
        $this->confirm($order);
        $this->actingAs(Merchant::query()->where('email', 'pots@example.test')->sole()->users()->sole(), 'merchant');
        $this->get('/merchant/orders/'.$order->number)->assertOk()->assertSee('مجاني للمشتري')
            ->assertSee('(المتجر يتحمل 50.00 ج.م، وتُضاف إلى كشف حسابك بعد التسليم)');

        // One thousandth under the amount: shipping is charged.
        $this->freeFrom('318.870');
        $this->flushSession();
        $this->assertSame('425.860', $this->placeOrder(['TF-001' => 1, 'TF-POT' => 1])->total);
    }

    public function test_the_amount_is_measured_after_the_coupon(): void
    {
        $this->fakeMail();
        $this->taxedMerchant();
        $this->freeFrom('300.000');
        Coupon::query()->create(['code' => 'WELCOME10', 'type' => 'percent', 'value' => '10.000', 'starts_at' => now()->subDay(), 'once_per_phone' => true, 'is_active' => true]);

        // 318.86 less 31.89 is 286.97, under 300.00.
        $order = $this->placeOrder(['TF-001' => 1, 'TF-POT' => 1], coupon: 'WELCOME10');
        $this->assertSame(['50.000', '50.000'], $order->merchantOrders->pluck('shipping_fee')->all());
        $this->assertSame('393.970', $order->total);
    }

    public function test_the_cart_says_how_much_is_missing_and_the_bar_shows_the_amount(): void
    {
        $this->taxedMerchant();
        $this->freeFrom('500.000');
        $cart = app(Cart::class);
        $cart->set('TF-001', 1);
        $cart->set('TF-POT', 1);
        $this->get('/cart')->assertOk()
            ->assertSee('شحن مجاني للطلبات من')->assertSee('500.00 ج.م')
            ->assertSee('باقي')->assertSee('181.14 ج.م')->assertSee('وتحصل على شحن مجاني.', false);

        $this->freeFrom('300.000');
        $this->get('/cart')->assertOk()->assertSee('الشحن مجاني لطلبك.')->assertDontSee('يُحسب في صفحة الدفع حسب المحافظة');

        // Never on the panels.
        $this->admin();
        $this->get('/admin')->assertOk()->assertDontSee('شحن مجاني للطلبات من');
    }

    public function test_the_order_is_not_placed_when_the_amount_changed_on_the_way(): void
    {
        $this->fakeMail();
        $this->freeFrom('100.000');
        app(Cart::class)->set('TF-001', 1);
        $page = $this->fill(Livewire::test(Checkout::class))->call('next')->call('next')->assertSee('الشحن مجاني لطلبك.');

        $this->freeFrom(null);
        $page->call('confirm')->assertRedirect('/cart');
        $this->assertSame(0, Order::query()->count());

        // As it is now, the order goes through with shipping.
        $page = $this->fill(Livewire::test(Checkout::class))->call('next')->call('next')->call('confirm')->assertRedirect('/checkout/done');
        $this->assertSame('199.000', Order::query()->sole()->total);
    }

    public function test_the_store_pays_the_merchant_the_free_shipping_and_takes_it_back_on_a_return(): void
    {
        $this->fakeMail();
        $merchant = $this->taxedMerchant();
        $this->travelTo(Carbon::parse('2026-12-10 10:00:00', 'UTC'));
        $this->freeFrom('100.000');
        $order = $this->placeOrder(['TF-POT' => 1]);
        $part = $order->merchantOrders->sole();
        $this->assertTrue($part->freeShippingOwed());
        $this->confirm($order);
        $this->admin();
        $t = app(Transitions::class);
        $t->move($part->fresh(), S::Confirmed, S::Shipped, Transitions::ADMIN);
        $t->move($part->fresh(), S::Shipped, S::Delivered, Transitions::ADMIN);
        $this->travelTo(Carbon::parse('2026-12-11 10:00:00', 'UTC'));
        $t->move($part->fresh(), S::Delivered, S::Returned, Transitions::ADMIN, 'تالف');

        $s = Payouts::statement($merchant->fresh(), SalesReport::day('2026-12-01'), SalesReport::day('2026-12-31'));
        $this->assertSame([
            [Payouts::DELIVERY, '14.900', null, '-14.900'],
            [Payouts::FREE_SHIPPING, null, '50.000', '35.100'],
            [Payouts::RETURN, null, '14.900', '50.000'],
            [Payouts::FREE_SHIPPING_RETURN, '50.000', null, '0.000'],
        ], array_map(fn ($r) => [$r['kind'], $r['debit'], $r['credit'], $r['balance']], $s['rows']));
        $this->assertSame('شحن مجاني طلب '.$order->number.' يتحمله المتجر', Payouts::details($s['rows'][1], true));
        $this->assertSame('عكس شحن مجاني طلب '.$order->number.' (مرتجع)', Payouts::details($s['rows'][3], false));

        // The admin's sales report has the free shipping; the merchant's has no such column.
        $report = SalesReport::build(SalesReport::day('2026-12-01'), SalesReport::day('2026-12-31'));
        $this->assertSame('50.000', $report['sum']['shipping_waived']);
        $this->admin();
        $this->get('/admin/reports?from=2026-12-01&to=2026-12-31')->assertOk()->assertSee('الشحن المجاني');
        $this->flushSession();
        $this->actingAs($merchant->users()->sole(), 'merchant');
        $this->get('/merchant/reports?from=2026-12-01&to=2026-12-31')->assertOk()->assertDontSee('الشحن المجاني');
    }

    public function test_no_statement_line_when_the_store_keeps_the_shipping_fee(): void
    {
        $this->fakeMail();
        $this->taxedMerchant();
        Setting::write('shipping_fee_to', MerchantOrder::SHIPPING_TO_STORE);
        $this->freeFrom('100.000');
        $part = $this->placeOrder(['TF-POT' => 1])->merchantOrders->sole();
        $this->assertSame(['0.000', '50.000'], [$part->shipping_fee, $part->shipping_waived]);
        $this->assertFalse($part->freeShippingOwed());
    }

    public function test_a_cancelled_shipment_leaves_the_rest_free(): void
    {
        $this->fakeMail();
        $this->taxedMerchant();
        $this->freeFrom('300.000');
        $order = $this->placeOrder(['TF-001' => 1, 'TF-POT' => 1]);
        [$own, $pot] = $order->merchantOrders->all();
        $this->admin();
        app(Transitions::class)->move($own, S::New, S::Cancelled, Transitions::ADMIN, 'نفد');

        $this->assertSame(['0.000', '50.000', '169.860'], [$pot->fresh()->shipping_fee, $pot->fresh()->shipping_waived, $order->fresh()->liveTotal()]);
    }

    public function test_the_settings_take_a_positive_amount_and_log_it(): void
    {
        $this->admin();
        foreach (['abc', '0', '12.3456'] as $wrong) {
            Livewire::test(Settings::class)->set('free_shipping_from', $wrong)->call('save')->assertHasErrors('free_shipping_from');
        }
        Livewire::test(Settings::class)->set('free_shipping_from', '١٠٠٠')->call('save')->assertHasNoErrors();
        $this->assertSame('1000.000', FreeShipping::stored());
        $this->assertSame(1, AdminLog::query()->where('action', 'settings.update')->count());
        $this->get('/admin/logs')->assertSee('الشحن مجاني للطلبات من');

        Livewire::test(Settings::class)->assertSet('free_shipping_from', '1000.00')->set('free_shipping_from', '')->call('save')->assertHasNoErrors();
        $this->assertNull(FreeShipping::stored());
    }

    private function fill($test)
    {
        return $test->set('name', 'سارة أحمد')->set('phone', '01051234567')->set('email', 'sara@example.test')
            ->set('city', 'الجيزة')->set('area', 'الروضة')->set('address', 'شارع 12، مبنى 4')->set('terms', true);
    }
}
