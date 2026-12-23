<?php

namespace Tests\Feature;

use App\Cart\Cart;
use App\Enums\MerchantOrderStatus as S;
use App\Livewire\Admin\Coupons as CouponsScreen;
use App\Livewire\Checkout;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Coupon;
use App\Models\Merchant;
use App\Models\Order;
use App\Orders\CouponRefused;
use App\Orders\Coupons;
use App\Orders\SalesReport;
use App\Orders\Transitions;
use App\Payments\Payouts;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/**
 * Discount coupons the store pays for (docs/15-pre-launch.md, part 21; D-394 to D-400, D-414).
 * The store's pot TF-001 is 149.00 without tax; the merchant's TF-POT is 169.86 with 14% tax,
 * and its shipping to Giza 57.00 with tax; the store's is 50.00.
 */
class CouponTest extends TestCase
{
    use MakesOrders;

    private function coupon(array $values = []): Coupon
    {
        return Coupon::query()->create($values + [
            'code' => 'WELCOME10', 'type' => 'percent', 'value' => '10.000', 'starts_at' => now()->subDay(), 'once_per_phone' => true, 'is_active' => true,
        ]);
    }

    private function admin(): Admin
    {
        $admin = Admin::query()->firstWhere('email', 'boss@example.test') ?? Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $admin;
    }

    private function refused(string $code, int $productsMinor, ?string $phone = null): string
    {
        try {
            app(Coupons::class)->check($code, $productsMinor, $phone);
        } catch (CouponRefused $e) {
            return $e->getMessage();
        }
        $this->fail($code.' was taken');
    }

    public function test_a_percent_is_split_over_the_shipments_and_shipping_keeps_its_price(): void
    {
        $this->fakeMail();
        $this->taxedMerchant();
        $this->coupon();
        $order = $this->placeOrder(['TF-001' => 1, 'TF-POT' => 1], coupon: 'WELCOME10');

        // 10% of 318.86 is 31.886, so 31.89: 14.90 on the store's 149.00 and the rest, 16.99, on the pot.
        [$own, $pot] = $order->merchantOrders->all();
        $this->assertSame(['14.900', '16.990'], [$own->discount, $pot->discount]);
        $this->assertSame(['199.000', '226.860'], [$own->total, $pot->total], 'each shipment keeps its own total');
        $this->assertSame(['184.100', '209.870'], [$own->due(), $pot->due()]);
        $this->assertSame(['WELCOME10', '31.890', '393.970'], [$order->coupon_code, $order->discount_total, $order->total]);
        $this->assertSame('393.970', $order->fresh()->liveTotal());
        $this->assertSame('318.860', $order->fresh()->itemsShown());

        // The buyer sees the line, and the merchant what to collect, without the code.
        $this->get('/orders/'.$order->number.'/print')->assertOk()->assertSee('خصم الكوبون (WELCOME10)')->assertSee('31.89')->assertSee('393.97');
        $this->actingAs(Merchant::query()->where('email', 'pots@example.test')->sole()->users()->sole(), 'merchant');
        $this->confirm($order);
        $this->get('/merchant/orders/'.$order->number)->assertOk()
            ->assertSee('يُحصّل من المشتري')->assertSee('209.87')->assertSee('(بعد خصم 16.99 يتحمله المتجر)')->assertDontSee('WELCOME10');
        $this->get('/merchant/orders/'.$order->number.'/print')->assertOk()->assertSee('209.87');
    }

    public function test_a_fixed_amount_stops_at_the_products_and_a_code_is_typed_any_way(): void
    {
        $this->fakeMail();
        $this->coupon(['code' => 'BIG-500', 'type' => 'fixed', 'value' => '500.000']);
        $this->assertSame('BIG-500', Coupons::normalize(' big-٥٠٠ '));

        $order = $this->placeOrder(['TF-001' => 1], coupon: Coupons::normalize('big-٥٠٠'));
        $this->assertSame(['149.000', '50.000'], [$order->discount_total, $order->total], 'only shipping is left to pay');
        $this->assertSame([1, 2, 3], Coupons::split(6, [1, 2, 3]));
        $this->assertSame([3, 3, 4], Coupons::split(10, [100, 100, 100]), 'the rounding goes to the last shipment');
    }

    public function test_every_refusal_has_its_message(): void
    {
        $this->fakeMail();
        $this->assertSame('الكود غير صحيح.', $this->refused('NOPE', 10000));
        $this->assertSame('الكود غير صحيح.', $this->refused('a b', 10000));

        $this->coupon(['code' => 'PAUSED', 'is_active' => false]);
        $this->coupon(['code' => 'LATER', 'starts_at' => now()->addDay()]);
        $this->coupon(['code' => 'OVER', 'ends_at' => now()->subMinute()]);
        foreach (['PAUSED', 'LATER', 'OVER'] as $code) {
            $this->assertSame('هذا الكود غير متاح الآن.', $this->refused($code, 10000));
        }

        $this->coupon(['code' => 'MIN500', 'min_order' => '500.000']);
        $this->assertSame('هذا الكود لطلب بقيمة 500.00 ج.م أو أكثر.', $this->refused('MIN500', 49999));
        app(Coupons::class)->check('MIN500', 50000, null);

        $this->coupon(['code' => 'ONE', 'max_uses' => 1, 'once_per_phone' => false]);
        $this->placeOrder(['TF-001' => 1], coupon: 'ONE');
        $this->assertSame('انتهت مرات استخدام هذا الكود.', $this->refused('ONE', 14900, '01099999999'));

        $this->coupon(['code' => 'MINE']);
        $first = $this->placeOrder(['TF-001' => 1], coupon: 'MINE');
        $this->assertSame('استخدمت هذا الكود من قبل.', $this->refused('MINE', 14900, '01051234567'));
        app(Coupons::class)->check('MINE', 14900, '01099999999');

        // The whole order cancelled: the use comes back (D-414).
        app(Transitions::class)->cancelByBuyer($first);
        app(Coupons::class)->check('MINE', 14900, '01051234567');
    }

    public function test_the_order_is_not_placed_when_the_coupon_stopped_in_the_meantime(): void
    {
        $this->fakeMail();
        $coupon = $this->coupon();
        $cart = app(Cart::class);
        $cart->set('TF-001', 1);
        $page = $this->fill(Livewire::test(Checkout::class))->call('next')->call('next')
            ->set('couponInput', 'welcome10')->call('applyCoupon')
            ->assertHasNoErrors()->assertSet('coupon', 'WELCOME10')->assertSee('خصم الكوبون (WELCOME10)')->assertSee('14.90');

        $coupon->update(['is_active' => false]);
        $page->call('confirm')->assertHasErrors('coupon')->assertSee('هذا الكود غير متاح الآن.')->assertSet('coupon', null)->assertNoRedirect();
        $this->assertSame(0, Order::query()->count());

        // Without it, the order goes through at the full price.
        $page->call('confirm')->assertRedirect('/checkout/done');
        $this->assertSame('199.000', Order::query()->sole()->total);
    }

    public function test_a_link_keeps_the_code_and_the_review_applies_it(): void
    {
        $this->fakeMail();
        $this->coupon();
        $this->get('/products?coupon=welcome10')->assertOk();
        $this->assertSame('WELCOME10', session(Coupons::SESSION));
        $this->get('/products?coupon=<b>')->assertOk();
        $this->assertSame('WELCOME10', session(Coupons::SESSION), 'a code of the wrong shape is ignored');

        app(Cart::class)->set('TF-001', 2);
        $this->fill(Livewire::test(Checkout::class))->assertSet('couponInput', 'WELCOME10')->assertSet('coupon', null)
            ->call('next')->call('next')
            ->assertSet('coupon', 'WELCOME10')->assertSee('29.80')
            ->call('confirm')->assertRedirect('/checkout/done');

        $order = Order::query()->sole();
        $this->assertSame(['WELCOME10', '29.800', '318.200'], [$order->coupon_code, $order->discount_total, $order->total]);
        $this->assertNull(session(Coupons::SESSION), 'used once, it leaves the session');
        $this->get('/checkout/done')->assertSee('خصم الكوبون (WELCOME10)');
    }

    public function test_the_merchant_statement_gets_the_coupon_and_loses_it_on_a_return(): void
    {
        $this->fakeMail();
        $merchant = $this->taxedMerchant();
        $this->travelTo(Carbon::parse('2026-12-10 10:00:00', 'UTC'));
        $this->coupon();
        $order = $this->placeOrder(['TF-POT' => 1], coupon: 'WELCOME10');
        $part = $order->merchantOrders->sole();
        $this->assertSame('16.990', $part->discount);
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
            [Payouts::COUPON, null, '16.990', '2.090'],
            [Payouts::RETURN, null, '14.900', '16.990'],
            [Payouts::COUPON_RETURN, '16.990', null, '0.000'],
        ], array_map(fn ($r) => [$r['kind'], $r['debit'], $r['credit'], $r['balance']], $s['rows']));
        $this->assertSame('خصم كوبون طلب '.$order->number.' يتحمله المتجر', Payouts::details($s['rows'][1], true));
        $this->assertSame('عكس خصم كوبون طلب '.$order->number.' (مرتجع)', Payouts::details($s['rows'][3], false));

        // The admin's sales report has the coupons the store paid; the merchant's has no such column.
        $report = SalesReport::build(SalesReport::day('2026-12-01'), SalesReport::day('2026-12-31'));
        $this->assertSame('16.990', $report['sum']['discount']);
        $this->admin(); // again: the day moved on, past the admin's idle time
        $this->get('/admin/reports?from=2026-12-01&to=2026-12-31')->assertOk()->assertSee('خصم الكوبونات');
        $this->flushSession();
        $this->actingAs($merchant->users()->sole(), 'merchant');
        $this->get('/merchant/reports?from=2026-12-01&to=2026-12-31')->assertOk()->assertDontSee('خصم الكوبونات');
    }

    public function test_the_admin_adds_edits_pauses_and_deletes_only_unused_coupons(): void
    {
        $this->fakeMail();
        $this->admin();
        $this->get('/admin/coupons')->assertOk()->assertSee('الكوبونات');

        Livewire::test(CouponsScreen::class)
            ->set('code', 'welcome10')->set('type', 'percent')->set('value', '150')->call('save')->assertHasErrors('value')
            ->set('value', '١٠')->set('max_uses', '100')->set('min_order', '500')->call('save')->assertHasNoErrors();
        $coupon = Coupon::query()->sole();
        $this->assertSame(['WELCOME10', '10.000', '500.000', 100, true, true], [$coupon->code, $coupon->value, $coupon->min_order, $coupon->max_uses, $coupon->once_per_phone, $coupon->is_active]);
        $this->assertSame('10%', $coupon->shown());
        $this->assertSame(1, AdminLog::query()->where('action', 'coupon.create')->count());

        Livewire::test(CouponsScreen::class)->set('code', 'WELCOME10')->set('value', '5')->call('save')->assertHasErrors('code');
        Livewire::test(CouponsScreen::class)->call('edit', $coupon->id)->assertSet('value', '10')->set('min_order', '')->call('save')->assertHasNoErrors();
        $this->assertNull($coupon->fresh()->min_order);
        $this->assertSame(1, AdminLog::query()->where('action', 'coupon.update')->count());

        Livewire::test(CouponsScreen::class)->call('toggle', $coupon->id);
        $this->assertFalse($coupon->fresh()->is_active);
        $this->get('/admin/coupons')->assertSee('موقوف');
        Livewire::test(CouponsScreen::class)->call('toggle', $coupon->id);

        // Used once: the code stays and it cannot be deleted.
        $coupon->update(['min_order' => null]);
        $this->placeOrder(['TF-001' => 1], coupon: 'WELCOME10');
        Livewire::test(CouponsScreen::class)->call('edit', $coupon->id)->set('code', 'OTHER')->call('save')->assertHasErrors('code');
        Livewire::test(CouponsScreen::class)->call('delete', $coupon->id)->assertHasErrors('delete');
        $this->assertNotNull($coupon->fresh());
        $this->get('/admin/coupons')->assertSee('1 من 100');

        $unused = $this->coupon(['code' => 'SPARE']);
        Livewire::test(CouponsScreen::class)->call('delete', $unused->id)->assertHasNoErrors();
        // It goes to the trash (docs/15-pre-launch.md, part 33).
        $this->assertNull(Coupon::query()->find($unused->id));
        $this->assertTrue($unused->fresh()->trashed());
        $this->get('/admin/logs')->assertSee('حذف كوبون');
    }

    private function fill($test)
    {
        return $test->set('name', 'سارة أحمد')->set('phone', '01051234567')->set('email', 'sara@example.test')
            ->set('city', 'الجيزة')->set('area', 'الروضة')->set('address', 'شارع 12، مبنى 4')->set('terms', true);
    }
}
