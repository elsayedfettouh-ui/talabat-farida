<?php

namespace Tests\Feature;

use App\Admin\StaleState;
use App\Cart\Cart;
use App\Catalog\Catalog;
use App\Enums\MerchantOrderStatus as S;
use App\Enums\PaymentMethod;
use App\Livewire\Admin\OrderList;
use App\Livewire\Admin\OrderShow;
use App\Livewire\Admin\SalesReport;
use App\Livewire\CancelOrder;
use App\Livewire\Merchant\OrderShow as MerchantOrderShow;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Customer;
use App\Models\Governorate;
use App\Models\Merchant;
use App\Models\MerchantOrder;
use App\Models\MerchantUser;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Orders\CartChanged;
use App\Orders\PlaceOrder;
use App\Orders\SalesReport as Report;
use App\Orders\Transitions;
use App\Payments\Payouts;
use App\Support\Amount;
use Database\Seeders\DemoMerchantsSeeder;
use Database\Seeders\DemoOrdersSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** Orders from checkout to delivery, cancel and return, in the store and both panels (docs/06-orders.md). */
class OrdersTest extends TestCase
{
    use MakesOrders;

    private function admin(): Admin
    {
        $admin = Admin::query()->firstWhere('email', 'boss@example.test') ?? Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $admin;
    }

    private function asMerchant(MerchantUser $user): void
    {
        $this->flushSession();
        $this->actingAs($user, 'merchant');
    }

    private function staff(Merchant $merchant, array $permissions, string $phone = '01059999999'): MerchantUser
    {
        $staff = $merchant->users()->create(['name' => 'فهد', 'email' => $phone.'@example.test', 'phone' => $phone, 'password' => 'secret123', 'permissions' => $permissions]);
        $staff->forceFill(['is_primary' => false])->save();

        return $staff;
    }

    /** A move as the page would send it; the admin's moves need an admin signed in for the log. */
    private function move(MerchantOrder $part, S $to, string $who = Transitions::ADMIN, ?string $reason = null): MerchantOrder
    {
        if ($who === Transitions::ADMIN && ! Auth::guard('admin')->check()) {
            $this->admin();
        }
        // Nothing ships before the store confirms it with the buyer and it is packed (docs/15-pre-launch.md, parts 20 and 50).
        if ($to === S::Shipped) {
            $this->ready($part);
        }

        return app(Transitions::class)->move($part->fresh(), $part->fresh()->status, $to, $who, $reason);
    }

    public function test_the_calculation_example(): void
    {
        $this->taxedMerchant();
        $this->get('/products/TF-POT')->assertRedirect();
        $this->followingRedirects()->get('/products/TF-POT')->assertSee('169.86')->assertSee('شامل الضريبة');

        $order = $this->placeOrder(['TF-POT' => 2]);
        $part = $order->merchantOrders->sole();
        $item = $part->items->sole();

        // Tax 14% (D-219); Cairo's shipping 50.00, once for this merchant, taxed like its products (docs/14-egypt.md, part 5).
        $this->assertSame(['149.000', '41.720', '339.720', '29.800'], [$item->unit_price, $item->tax_amount, $item->line_total, $item->commission_amount]);
        $this->assertSame(['298.000', '50.000', '7.000', '48.720', '29.800', '396.720', 'merchant'],
            [$part->subtotal, $part->shipping_fee, $part->shipping_tax, $part->tax_total, $part->commission_total, $part->total, $part->shipping_fee_to]);
        $this->assertSame('366.920', $part->net());
        $this->assertSame(['298.000', '50.000', '48.720', '396.720'], [$order->subtotal, $order->shipping_total, $order->tax_total, $order->total]);
        $this->assertSame('57.000', $order->shippingShown());
    }

    public function test_shipping_to_the_store_is_owed_by_a_cash_on_delivery_merchant(): void
    {
        // The super admin gives shipping to the store (D-232): saved on each new shipment.
        Setting::write('shipping_fee_to', 'store');
        $this->taxedMerchant();
        $part = $this->placeOrder(['TF-POT' => 1])->merchantOrders->sole();

        $this->assertSame('store', $part->shipping_fee_to);
        $this->assertSame('57.000', $part->storeShipping());
        // Net = total − commission − shipping kept by the store.
        $this->assertSame(Amount::sub(Amount::sub($part->total, $part->commission_total), '57.000'), $part->net());

        // A later change of the setting does not touch this shipment.
        Setting::write('shipping_fee_to', 'merchant');
        $this->assertSame('store', $part->fresh()->shipping_fee_to);
    }

    public function test_a_cash_merchant_owes_the_commission_and_the_store_shipping_on_the_delivery_day(): void
    {
        // Cash on delivery (D-217): the merchant kept 226.86, so it owes the commission 14.90,
        // plus Giza's 57.00 with tax when shipping goes to the store (D-232, docs/07-payments-shipping.md, part 10).
        $merchant = $this->taxedMerchant();
        Setting::write('shipping_fee_to', 'store');
        $toStore = $this->placeOrder(['TF-POT' => 1])->merchantOrders->sole();
        Setting::write('shipping_fee_to', 'merchant');
        $toMerchant = $this->placeOrder(['TF-POT' => 1])->merchantOrders->sole();
        foreach ([$toStore, $toMerchant] as $part) {
            $this->move($part, S::Shipped);
            $this->move($part, S::Delivered);
        }

        // Both count on the delivery day (D-280), and all of it is still in the return window (D-288).
        $statement = Payouts::statement($merchant);
        $this->assertSame(['71.900', '14.900'], array_column($statement['rows'], 'debit'));
        $this->assertSame(['-71.900', '-86.800'], array_column($statement['rows'], 'balance'));
        $this->assertSame(['-86.800', '-86.800'], [$statement['balance'], $statement['waiting']]);

        $this->travel(Transitions::RETURN_DAYS + 1)->days();
        $statement = Payouts::statement($merchant->fresh());
        $this->assertSame(['-86.800', '0.000'], [$statement['balance'], $statement['waiting']]);
    }

    public function test_two_merchants_make_two_shipments_and_prices_stay_as_ordered(): void
    {
        $mail = $this->fakeMail();
        $this->taxedMerchant();
        $order = $this->placeOrder(['TF-001' => 1, 'TF-POT' => 1]);

        $this->assertSame(1001, $order->number);
        $this->assertCount(2, $order->merchantOrders);
        $this->assertSame(11, ProductVariant::query()->where('sku', 'TF-001')->value('qty'));
        $this->assertSame(9, ProductVariant::query()->where('sku', 'TF-POT')->value('qty'));
        // The buyer gets a message; the merchants once the store confirms it (part 7, docs/15-pre-launch.md, part 20.5).
        $this->assertCount(1, $mail->sent);
        $this->assertStringContainsString('1001', $mail->sent[0][1]);
        $this->admin();
        app(Transitions::class)->confirmOrder($order);
        $this->assertCount(3, $mail->sent);

        ProductVariant::query()->where('sku', 'TF-001')->update(['price' => '200.00']);
        $this->assertSame('149.000', $order->fresh()->merchantOrders->first()->items->first()->unit_price);

        // The buyer sees two shipments without any merchant name (D-126, D-036).
        $this->get('/track/1001')->assertOk()->assertSee('شحنة 1')->assertSee('شحنة 2')->assertDontSee('بيت القدور');
        $this->get('/orders/1001/print')->assertOk()->assertSee('قدر كبير')->assertDontSee('بيت القدور')->assertDontSee('فاتورة ضريبية');
        $this->assertSame(1002, $this->placeOrder(['TF-006' => 1])->number);
    }

    public function test_the_last_piece_goes_to_one_buyer(): void
    {
        $this->taxedMerchant(qty: 1);
        $cart = app(Cart::class);
        $cart->set('TF-POT', 1);
        $late = $cart->review(app(Catalog::class)); // The second buyer checked the cart before the first one paid.
        $cart->clear();

        $this->placeOrder(['TF-POT' => 1]);

        $this->expectException(CartChanged::class);
        try {
            $giza = Governorate::openNamed('الجيزة');
            app(PlaceOrder::class)->place($late->to($giza), ['name' => 'ثاني', 'phone' => '01000000009', 'email' => 'second@example.test', 'city' => 'الجيزة', 'area' => 'حي', 'address' => 'شارع 1', 'note' => ''], PaymentMethod::Cod, null, $giza);
        } finally {
            $this->assertSame(1, Order::query()->count());
            $this->assertSame(0, ProductVariant::query()->where('sku', 'TF-POT')->value('qty'));
        }
    }

    /** BUG-010: order 1004 told the buyer "delivered" twice for one shipment after a correction (D-209). */
    public function test_shipped_and_delivered_go_once_per_shipment_even_after_a_correction(): void
    {
        $mail = $this->fakeMail();
        $this->taxedMerchant();
        [$first, $second] = $this->placeOrder(['TF-001' => 1, 'TF-POT' => 1])->merchantOrders->all();
        $mail->sent = [];
        $texts = fn (string $key) => array_values(array_filter($mail->sent, fn ($m) => $m[1] === __('orders.notify.'.$key.'.text', ['number' => 1001])));

        $this->move($first, S::Shipped);
        $this->move($first, S::Ready); // correction
        $this->move($first, S::Shipped);
        $this->move($first, S::Delivered);
        $this->move($first, S::Shipped); // correction
        $this->move($first, S::Delivered);
        $this->assertCount(1, $texts('shipped_part'));
        $this->assertCount(1, $texts('delivered_part'));
        $this->assertNotNull($first->fresh()->buyer_told_shipped_at);
        $this->assertNotNull($first->fresh()->buyer_told_delivered_at);

        // The other shipment still gets its own messages.
        $this->move($second, S::Shipped, Transitions::MERCHANT);
        $this->move($second, S::Delivered, Transitions::MERCHANT);
        $this->assertCount(2, $texts('shipped_part'));
        $this->assertCount(2, $texts('delivered_part'));
        $this->assertCount(4, $mail->sent);
    }

    /** One shipment is the whole order, so its cancel is told as "your order" (docs/15-pre-launch.md, part 51, D-536). */
    public function test_cancelling_the_only_shipment_tells_the_buyer_the_order_is_cancelled(): void
    {
        $mail = $this->fakeMail();
        $this->taxedMerchant();
        $texts = fn (string $key, int $number) => array_values(array_filter($mail->sent, fn ($m) => $m[1] === __('orders.notify.'.$key.'.text', ['number' => $number, 'reason' => 'نفدت الكمية'])));

        $this->move($this->placeOrder(['TF-POT' => 1])->merchantOrders->sole(), S::Cancelled, reason: 'نفدت الكمية');
        $this->assertCount(1, $texts('cancelled', 1001));
        $this->assertCount(0, $texts('cancelled_part', 1001));

        // The rest of the order still comes, so it stays "a shipment of your order".
        $this->move($this->placeOrder(['TF-001' => 1, 'TF-POT' => 1])->merchantOrders->first(), S::Cancelled, reason: 'نفدت الكمية');
        $this->assertCount(1, $texts('cancelled_part', 1002));
        $this->assertCount(0, $texts('cancelled', 1002));
    }

    public function test_moves_follow_the_table(): void
    {
        $part = $this->placeOrder(['TF-001' => 1])->merchantOrders->sole();

        foreach ([[S::Delivered, Transitions::MERCHANT], [S::Returned, Transitions::ADMIN], [S::New, Transitions::ADMIN]] as [$to, $who]) {
            try {
                $this->move($part, $to, $who);
                $this->fail('Moved to '.$to->value.' by '.$who);
            } catch (StaleState) {
                $this->assertSame(S::New, $part->fresh()->status);
            }
        }
        // Nothing ships before the store confirms it with the buyer (docs/15-pre-launch.md, part 20).
        foreach ([Transitions::MERCHANT, Transitions::ADMIN] as $who) {
            try {
                app(Transitions::class)->move($part->fresh(), S::New, S::Shipped, $who);
                $this->fail('Shipped before the confirm by '.$who);
            } catch (StaleState) {
                $this->assertSame(S::New, $part->fresh()->status);
            }
        }
        $this->assertSame([S::Cancelled], Transitions::next($part->fresh(), Transitions::ADMIN), 'confirming is the order box, not a shipment button');

        $this->move($part, S::Shipped, Transitions::MERCHANT);
        $this->assertNotNull($part->fresh()->shipped_at);

        // A page that still shows "confirmed" is refused, and nothing changes.
        try {
            app(Transitions::class)->move($part->fresh(), S::Confirmed, S::Shipped, Transitions::ADMIN);
            $this->fail('Moved from a stale page');
        } catch (StaleState $e) {
            $this->assertSame(__('orders.changed'), $e->getMessage());
        }

        // Only the admin steps back, and the date goes with it.
        $this->assertSame([S::Delivered], Transitions::next($part->fresh(), Transitions::MERCHANT));
        $this->assertSame([S::Delivered, S::Cancelled, S::Ready], Transitions::next($part->fresh(), Transitions::ADMIN));
        $this->move($part, S::Ready);
        $this->assertNull($part->fresh()->shipped_at);
        $this->assertNotNull($part->fresh()->ready_at);
        $this->move($part, S::Confirmed);
        $this->assertNull($part->fresh()->ready_at);
    }

    public function test_admin_cancels_with_a_reason_and_the_stock_comes_back(): void
    {
        $mail = $this->fakeMail();
        $this->taxedMerchant();
        $order = $this->placeOrder(['TF-001' => 2, 'TF-POT' => 1], forget: true);
        [$own, $pot] = $order->merchantOrders->all();
        $this->move($pot, S::Shipped);
        $this->admin();

        Livewire::test(OrderShow::class, ['order' => $order])
            ->call('move', $pot->id, 'shipped', 'cancelled')
            ->assertSet('askPart', $pot->id)
            ->call('confirmReason')
            ->assertHasErrors('reason')
            ->set('reason', str_repeat('أ', 256))
            ->call('confirmReason')
            ->assertSee(__('orders.reason_max'))
            ->set('reason', 'الكمية تالفة')
            ->call('confirmReason')
            ->assertHasNoErrors()
            ->assertSet('askPart', null);

        $pot->refresh();
        $this->assertSame([S::Cancelled, 'admin', 'الكمية تالفة'], [$pot->status, $pot->cancelled_by, $pot->cancel_reason]);
        $this->assertSame(10, ProductVariant::query()->where('sku', 'TF-POT')->value('qty'));
        $this->assertSame(10, ProductVariant::query()->where('sku', 'TF-001')->value('qty'), 'the other shipment is untouched');
        $this->assertSame(S::New, $own->fresh()->status);
        $log = AdminLog::query()->where('action', 'order.cancel')->sole();
        $this->assertSame([$order->number, 'order', 'الكمية تالفة'], [(int) $log->subject_id, $log->subject_type, $log->reason]);
        $sent = $mail->sent;
        $this->assertStringContainsString('الكمية تالفة', end($sent)[1]);

        // The buyer sees the reason under the shipment, and pays the rest.
        session()->put(PlaceOrder::SEEN, [$order->id]);
        $this->get('/orders/1001/print')->assertSee(__('store.orders.due'))->assertSee('348.00');
        $this->get('/track/1001')->assertSee('سبب الإلغاء: الكمية تالفة')->assertDontSee('بيت القدور');
    }

    public function test_buyer_cancels_only_while_nothing_is_packed(): void
    {
        $mail = $this->fakeMail();
        $this->taxedMerchant();
        $order = $this->placeOrder(['TF-001' => 1, 'TF-POT' => 1]);
        [, $pot] = $order->merchantOrders->all();
        $this->confirm($order);

        $this->move($pot, S::Shipped);
        Livewire::test(CancelOrder::class, ['number' => 1001])->call('cancel')->assertHasErrors('cancel');
        $this->move($pot, S::Ready);
        Livewire::test(CancelOrder::class, ['number' => 1001])->call('cancel')->assertHasErrors('cancel');
        $this->move($pot, S::Confirmed);

        $mail->sent = [];
        Livewire::test(CancelOrder::class, ['number' => 1001])->call('cancel')->assertHasNoErrors();
        $this->assertSame([S::Cancelled, S::Cancelled], $order->fresh()->merchantOrders->pluck('status')->all());
        $this->assertSame(['customer', null], [$pot->fresh()->cancelled_by, $pot->fresh()->cancel_reason]);
        $this->assertSame(12, ProductVariant::query()->where('sku', 'TF-001')->value('qty'));
        $this->assertCount(3, $mail->sent, 'buyer and both merchants');
        $this->get('/track/1001')->assertSee('أُلغي بطلب من المشتري.');

        // Someone else's order is not theirs to cancel.
        $this->placeOrder(['TF-006' => 1], '01000000002', forget: true);
        Livewire::test(CancelOrder::class, ['number' => 1002])->call('cancel')->assertNotFound();
    }

    public function test_returns_are_open_for_fourteen_days_and_keep_the_stock(): void
    {
        $this->assertSame(14, Transitions::RETURN_DAYS, 'the window the store promises (D-516)');
        $part = $this->placeOrder(['TF-001' => 1])->merchantOrders->sole();
        $this->move($part, S::Shipped);
        $this->move($part, S::Delivered);

        $this->travel(Transitions::RETURN_DAYS - 1)->days();
        $this->assertContains(S::Returned, Transitions::next($part->fresh(), Transitions::ADMIN));
        $this->admin();
        $this->move($part, S::Returned, reason: 'المشتري رجعها');
        $this->assertSame([S::Returned, 'المشتري رجعها'], [$part->fresh()->status, $part->fresh()->return_reason]);
        $this->assertSame(11, ProductVariant::query()->where('sku', 'TF-001')->value('qty'), 'no restock on return (D-125)');

        $late = $this->placeOrder(['TF-001' => 1])->merchantOrders->sole();
        $this->move($late, S::Shipped);
        $this->move($late, S::Delivered);
        $this->travel(Transitions::RETURN_DAYS + 1)->days();
        $this->assertNotContains(S::Returned, Transitions::next($late->fresh(), Transitions::ADMIN));
        $this->expectExceptionMessage('انتهت مدة الإرجاع (14 يوماً من التوصيل).');
        $this->move($late, S::Returned, reason: 'متأخر');
    }

    public function test_report_counts_deliveries_by_cairo_day(): void
    {
        $this->taxedMerchant();
        $this->travelTo(Carbon::parse('2026-12-31 20:00:00', 'UTC'));
        $order = $this->placeOrder(['TF-001' => 1, 'TF-POT' => 2]);
        foreach ($order->merchantOrders as $part) {
            $this->move($part, S::Shipped);
        }
        // 22:30 in UTC is already 1 January in Cairo (UTC+2 in winter).
        $this->travelTo(Carbon::parse('2026-12-31 22:30:00', 'UTC'));
        foreach ($order->merchantOrders as $part) {
            $this->move($part, S::Delivered);
        }

        // The two shipments were placed on 31 December in Cairo and delivered on 1 January (D-289).
        $day = fn (string $d) => Report::day($d);
        $december = Report::build($day('2026-12-31'), $day('2026-12-31'));
        $this->assertSame([2, 0, '0.000'], [$december['sum']['count'], $december['sum']['delivered'], $december['sum']['subtotal']]);
        $report = Report::build($day('2027-01-01'), $day('2027-01-31'));
        $this->assertCount(2, $report['rows']);
        $this->assertSame('طلبات فريدة', $report['rows'][0]['key']->trade_name, 'the store comes first');
        $pots = $report['rows'][1];
        $this->assertSame([0, 1, '298.000', '48.720', '50.000', '29.800', '366.920'],
            [$pots['count'], $pots['delivered'], $pots['subtotal'], $pots['tax_total'], $pots['shipping_fee'], $pots['commission_total'], $pots['net']]);
        $this->assertSame([2, '447.000', '565.920'], [$report['sum']['delivered'], $report['sum']['subtotal'], $report['sum']['net']]);

        // A return stays in the month it was delivered in, and shows in the returned columns of its own day.
        $this->admin();
        $store = $order->merchantOrders->first();
        $this->move($store, S::Returned, reason: 'رجعت');
        $after = Report::build($day('2027-01-01'), $day('2027-01-31'));
        $this->assertSame([2, '447.000', 1, '100.0', '565.920'], [$after['sum']['delivered'], $after['sum']['subtotal'], $after['rows'][0]['returned'], $after['rows'][0]['return_rate'], $after['sum']['net']]);
        $this->assertSame(Amount::stored(Amount::milli('565.920') - Amount::milli($store->fresh()->net())), $after['sum']['net_after']);

        Livewire::test(SalesReport::class)->assertSet('from', '2027-01-01')->assertSet('to', '2027-01-01')->assertSee('366.92');
        Livewire::test(SalesReport::class)->set('from', '2027-02-01')->set('to', '2027-01-01')->assertSee(__('panel.report.bad_range'));
    }

    public function test_times_show_in_cairo_time(): void
    {
        $this->travelTo(Carbon::parse('2026-12-05 22:30:00', 'UTC'));
        $order = $this->placeOrder(['TF-001' => 1]);
        $this->assertSame('2026-12-05 22:30:00', $order->getRawOriginal('created_at'), 'stored in UTC');

        $this->get('/track/1001')->assertSee('2026/12/06');
        $this->admin();
        $this->get('/admin/orders')->assertSee('2026-12-06 00:30');
    }

    public function test_admin_list_tabs_search_and_merchant_filter(): void
    {
        $pots = $this->taxedMerchant();
        $a = $this->placeOrder(['TF-001' => 1], '01011111111');
        $b = $this->placeOrder(['TF-POT' => 1], '01022222222');
        $this->move($b->merchantOrders->sole(), S::Shipped);
        $c = $this->placeOrder(['TF-006' => 1], '01033333344');
        $this->move($c->merchantOrders->sole(), S::Cancelled, reason: 'بطلب الإدارة');
        $this->admin();

        $numbers = fn ($test) => $test->viewData('orders')->pluck('number')->all();
        $this->assertSame([1003, 1002, 1001], $numbers(Livewire::test(OrderList::class)));
        // 1001 waits for the store to confirm it, then to be packed, then to ship (docs/15-pre-launch.md, parts 20.6 and 50).
        $this->assertSame([1001], $numbers(Livewire::test(OrderList::class)->set('tab', 'pending')));
        $this->assertSame([], $numbers(Livewire::test(OrderList::class)->set('tab', 'new')));
        $this->confirm($a);
        $this->assertSame([1001], $numbers(Livewire::test(OrderList::class)->set('tab', 'new')));
        $this->assertSame([], $numbers(Livewire::test(OrderList::class)->set('tab', 'pending')));
        $this->assertSame([], $numbers(Livewire::test(OrderList::class)->set('tab', 'ready')));
        $this->ready($a);
        $this->assertSame([1001], $numbers(Livewire::test(OrderList::class)->set('tab', 'ready')));
        $this->assertSame([], $numbers(Livewire::test(OrderList::class)->set('tab', 'new')));
        $this->assertSame([1002], $numbers(Livewire::test(OrderList::class)->set('tab', 'shipped')));
        $this->assertSame([1003], $numbers(Livewire::test(OrderList::class)->set('tab', 'cancelled')));
        $this->assertSame([1002], $numbers(Livewire::test(OrderList::class)->set('q', '٠١٠٢٢')));
        $this->assertSame([1001], $numbers(Livewire::test(OrderList::class)->set('q', '1001')));
        $this->assertSame([1002], $numbers(Livewire::test(OrderList::class)->set('merchant', (string) $pots->id)));
    }

    public function test_admin_order_pages_and_delivery_details(): void
    {
        $this->taxedMerchant();
        $order = $this->placeOrder(['TF-001' => 1, 'TF-POT' => 1]);
        // A buyer's orders are found by the Google email (docs/14-egypt.md, part 2).
        $customer = Customer::create(['phone' => '01051234567', 'email' => 'sara@example.test']);
        $this->admin();

        $this->get('/admin/orders')->assertOk()->assertSee('1001');
        $this->get('/admin/orders/1001')->assertOk()->assertSee('بيت القدور')->assertSee('صافي التاجر')->assertSee('211.96');
        $this->get('/admin/orders/1001/print')->assertOk()->assertDontSee('بيت القدور');
        $this->get('/admin/orders/9999')->assertNotFound();
        $this->get('/admin/reports')->assertOk();
        $this->get('/admin/customers/'.$customer->id)->assertOk()->assertSee('/admin/orders/1001');

        Livewire::test(OrderShow::class, ['order' => $order])
            ->call('edit')
            ->assertSet('details.city', 'الجيزة')
            ->set('details.city', 'م')
            ->call('saveDetails')
            ->assertHasErrors('details.city')
            ->set('details.city', 'الإسكندرية')
            ->set('details.phone', '٠١٠ ٥٠٠٠ ٠٠٠٠')
            ->call('saveDetails')
            ->assertHasNoErrors()
            ->assertSet('editing', false);

        $this->assertSame(['الإسكندرية', '01050000000'], [$order->fresh()->city, $order->fresh()->phone]);
        $log = AdminLog::query()->where('action', 'order.details')->sole();
        // assertEquals: MySQL keeps JSON keys in its own order.
        $this->assertEquals(['الهاتف' => ['01051234567', '01050000000'], 'المحافظة' => ['الجيزة', 'الإسكندرية']], $log->changes);
        $this->get('/admin/logs')->assertSee('/admin/orders/1001');
    }

    public function test_merchant_sees_only_their_shipment(): void
    {
        $pots = $this->taxedMerchant();
        $this->confirm($this->placeOrder(['TF-001' => 1, 'TF-POT' => 2]));
        $this->confirm($this->placeOrder(['TF-006' => 1])); // 1002 has nothing from this merchant.
        // 1003 is from this merchant, but waits for the store to confirm it, so the merchant does not see it (D-412).
        $this->placeOrder(['TF-POT' => 1]);
        $this->asMerchant($pots->users()->sole());

        $this->get('/merchant')->assertOk()->assertSee('طلبات جديدة');
        // By their links: a bare number can turn up inside the page's random tokens.
        $this->get('/merchant/orders')->assertOk()->assertSee(route('merchant.orders.show', 1001))
            ->assertDontSee(route('merchant.orders.show', 1002))->assertDontSee(route('merchant.orders.show', 1003));
        $this->get('/merchant/orders/1001')->assertOk()
            ->assertSee('سارة أحمد')->assertSee('01051234567')->assertSee('قدر كبير')->assertSee('366.92')
            ->assertDontSee('قدر طبخ بغطاء')->assertDontSee('595.72');
        $this->get('/merchant/orders/1001/print')->assertOk()->assertSee('قدر كبير')->assertDontSee('قدر طبخ بغطاء');
        $this->get('/merchant/orders/1002')->assertNotFound();
        $this->get('/merchant/orders/1002/print')->assertNotFound();
        $this->get('/merchant/orders/1003')->assertNotFound();
        $this->get('/merchant/reports')->assertOk();
    }

    public function test_merchant_buttons_need_the_order_status_permission(): void
    {
        $pots = $this->taxedMerchant();
        $part = $this->placeOrder(['TF-POT' => 1])->merchantOrders->sole();
        $this->confirm($part);

        $viewer = $this->staff($pots, ['orders']);
        $this->asMerchant($viewer);
        $this->get('/merchant/orders/1001')->assertOk()->assertDontSee('wire:click="move(', false);
        Livewire::test(MerchantOrderShow::class, ['part' => $part])->call('move', $part->id, 'confirmed', 'ready')->assertForbidden();
        $this->get('/merchant/reports')->assertForbidden();

        $viewer->forceFill(['permissions' => ['orders', 'order_status']])->save();
        $this->asMerchant($viewer->fresh());
        Livewire::test(MerchantOrderShow::class, ['part' => $part])
            ->assertSee(__('orders.moves.ready'))
            ->call('move', $part->id, 'confirmed', 'cancelled')
            ->set('reason', 'نفدت الكمية عندنا')
            ->call('confirmReason')
            ->assertHasNoErrors();
        $this->assertSame([S::Cancelled, 'merchant'], [$part->fresh()->status, $part->fresh()->cancelled_by]);
        $this->assertSame(0, AdminLog::query()->count(), 'merchant moves are not in the admin log');

        $this->asMerchant($this->staff($pots, [], '01058888888'));
        $this->get('/merchant/orders')->assertForbidden();
    }

    public function test_demo_orders_cover_every_state(): void
    {
        Storage::fake('local');
        $this->seed([DemoMerchantsSeeder::class, DemoOrdersSeeder::class]);

        $orders = Order::query()->with('merchantOrders')->orderBy('number')->get();
        $this->assertSame([1001, 1002, 1003, 1004, 1005], $orders->pluck('number')->all());
        $this->assertSame([[S::Returned], [S::Cancelled], [S::Delivered], [S::Shipped, S::Confirmed], [S::New]],
            $orders->map(fn (Order $o) => $o->merchantOrders->pluck('status')->all())->all());
        // Cash on delivery only at launch (D-217), shipped to Cairo.
        $this->assertTrue($orders->every(fn (Order $o) => $o->payment_status->value === 'on_delivery' && $o->city === 'القاهرة'));
        $this->assertTrue($orders->every(fn (Order $o) => $o->email === DemoOrdersSeeder::EMAIL));
        $this->assertSame('نفدت الكمية عندنا', $orders[1]->merchantOrders->sole()->cancel_reason);
        $this->assertTrue($orders->every(fn (Order $o) => $o->phone === DemoOrdersSeeder::PHONE));
    }

    public function test_product_by_sku_moves_to_its_id(): void
    {
        $id = ProductVariant::query()->where('sku', 'TF-001')->value('product_id');
        $this->get('/products/TF-001')->assertStatus(301)->assertRedirect('/products/'.$id.'?sku=TF-001');
        $this->get('/products/'.$id)->assertOk()->assertSee('قدر طبخ بغطاء');
        $this->get('/products/'.$id.'?sku=TF-001')->assertOk();
        $this->get('/products/NOPE-1')->assertNotFound();
    }

    /** The print page names the store currency, like the amounts' symbol, even for an order placed in another one (docs/15-pre-launch.md, part 12, D-328). */
    public function test_the_print_page_names_the_store_currency_once(): void
    {
        $this->taxedMerchant();
        $order = $this->placeOrder(['TF-001' => 1]);

        $this->get('/orders/'.$order->number.'/print')->assertOk()
            ->assertSee('المبالغ بالجنيه المصري وشاملة الضريبة.')
            ->assertDontSee('بالال');

        // An old order placed when the store was in riyals.
        $order->forceFill(['currency' => 'SAR'])->save();
        $this->get('/orders/'.$order->number.'/print')->assertOk()
            ->assertSee('المبالغ بالجنيه المصري')
            ->assertSee('ج.م')
            ->assertDontSee('الريال السعودي');
    }
}
