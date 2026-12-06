<?php

namespace Tests\Feature;

use App\Admin\ProductReview;
use App\Auth\PhoneCodes;
use App\Auth\TaqnyatSmsSender;
use App\Enums\MerchantOrderStatus as S;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\PaymentController;
use App\Livewire\Admin\OrderShow;
use App\Livewire\Admin\PayoutShow;
use App\Livewire\Merchant\OrderShow as MerchantOrderShow;
use App\Livewire\Merchant\Payouts as MerchantPayouts;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Merchant;
use App\Models\MerchantOrder;
use App\Models\MerchantPayout;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Orders\Transitions;
use App\Payments\CardPayments;
use App\Payments\Moyasar;
use App\Payments\Payouts;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** Card payments, refunds, tracking, text messages and payouts (docs/07-payments-shipping.md). */
class PaymentsTest extends TestCase
{
    use MakesOrders;

    /** Payments Moyasar knows about, by id. @var array<string, array<string, mixed>> */
    private array $remote = [];

    private bool $refundsFail = false;

    protected function setUp(): void
    {
        parent::setUp();
        // Made-up test values; real keys live in .env only (D-141).
        config([
            'services.moyasar.publishable_key' => 'pk_test_example',
            'services.moyasar.secret_key' => 'sk_test_example',
            'services.moyasar.webhook_secret' => 'hook-secret',
        ]);
        Http::preventStrayRequests();
        Http::fake(['api.moyasar.com/*' => fn (Request $request) => $this->moyasar($request)]);
    }

    /** A small Moyasar: fetch and refund the payments in $remote. */
    private function moyasar(Request $request)
    {
        if (! preg_match('#/v1/payments/([^/]+)(/refund)?$#', parse_url($request->url(), PHP_URL_PATH), $m) || ! isset($this->remote[$m[1]])) {
            return Http::response(['type' => 'record_not_found'], 404);
        }
        $this->assertSame('Basic '.base64_encode('sk_test_example:'), $request->header('Authorization')[0]);
        if (($m[2] ?? '') === '/refund') {
            if ($this->refundsFail) {
                return Http::response(['type' => 'api_error', 'message' => 'Gateway down'], 500);
            }
            $this->remote[$m[1]]['refunded'] += $request['amount'];
            $this->remote[$m[1]]['status'] = 'refunded';
        }

        return Http::response($this->remote[$m[1]]);
    }

    private function pay(Order $order, string $status = 'paid', ?int $amount = null, string $id = 'pay_1'): string
    {
        $this->remote[$id] = [
            'id' => $id, 'status' => $status, 'amount' => $amount ?? Moyasar::toHalalas($order->total), 'currency' => 'SAR', 'refunded' => 0,
            'metadata' => ['order_number' => (string) $order->number],
            'source' => ['type' => 'creditcard', 'company' => 'mada', 'number' => '4201-32XX-XXXX-1010', 'message' => $status === 'paid' ? 'APPROVED' : 'INSUFFICIENT FUNDS'],
        ];

        return $id;
    }

    private function webhook(string $type, string $paymentId, string $eventId = 'evt_1', string $token = 'hook-secret', bool $live = false)
    {
        return $this->postJson('/webhooks/moyasar', [
            'id' => $eventId, 'type' => $type, 'created_at' => now()->toIso8601String(), 'secret_token' => $token,
            'account_name' => 'Store', 'live' => $live, 'data' => ['id' => $paymentId],
        ]);
    }

    private function cardOrder(int $qty = 1): Order
    {
        return $this->placeOrder(['TF-POT' => $qty], pay: PaymentMethod::Card);
    }

    private function admin(): Admin
    {
        $admin = Admin::query()->firstOrCreate(['email' => 'boss@example.test'], ['name' => 'المدير', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $admin;
    }

    public function test_a_card_order_waits_hidden_from_the_merchant_and_holds_its_stock(): void
    {
        $sms = $this->fakeSms();
        $merchant = $this->taxedMerchant();
        $order = $this->cardOrder(2);

        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertTrue($order->payment_expires_at->between(now()->addMinutes(29), now()->addMinutes(31)));
        $this->assertSame(8, ProductVariant::query()->where('sku', 'TF-POT')->value('qty'));
        $this->assertSame([], $sms->sent, 'No message before payment.');
        $this->assertSame(0, MerchantOrder::query()->shownToMerchant()->where('merchant_id', $merchant->id)->count());

        $this->actingAs($merchant->users()->first(), 'merchant');
        $this->get(route('merchant.orders.show', $order->number))->assertNotFound();
    }

    public function test_the_pay_page_needs_its_signed_link_and_carries_the_amount_in_halalas(): void
    {
        $this->taxedMerchant();
        $order = $this->cardOrder();

        $this->get(route('order.pay', $order->number))->assertForbidden();
        $this->get(PaymentController::link($order))->assertOk()
            ->assertSee('moyasar-payment-form@2.3.1', false)
            ->assertSee('"amount":20010', false)
            ->assertSee('"order_number":"'.$order->number.'"', false)
            ->assertDontSee('sk_test_example');
    }

    public function test_a_successful_payment_marks_the_order_paid_once(): void
    {
        $sms = $this->fakeSms();
        $merchant = $this->taxedMerchant();
        $order = $this->cardOrder();
        $id = $this->pay($order);

        $this->get(route('order.paid', [$order->number, 'id' => $id, 'status' => 'paid']))->assertRedirect(route('checkout.done'));
        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('1010', $order->payments()->value('card_last4'));
        $this->assertSame(1, MerchantOrder::query()->shownToMerchant()->where('merchant_id', $merchant->id)->count());

        // The webhook for the same payment, twice, and the way back again: still one set of messages.
        $this->webhook('payment_paid', $id)->assertOk();
        $this->webhook('payment_paid', $id)->assertOk();
        $this->get(route('order.paid', [$order->number, 'id' => $id]))->assertRedirect(route('checkout.done'));
        $this->assertCount(2, $sms->sent, 'One "placed" to the buyer and one "new order" to the merchant.');
        $this->assertSame(1, \DB::table('webhook_events')->count());
    }

    public function test_a_failed_or_cancelled_payment_leaves_the_order_waiting(): void
    {
        $this->taxedMerchant();
        $order = $this->cardOrder();
        $id = $this->pay($order, 'failed');

        // The link says "paid", but Moyasar says failed: the link is not trusted.
        $this->get(route('order.paid', [$order->number, 'id' => $id, 'status' => 'paid']))
            ->assertRedirect()->assertSessionHas('pay_error', 'INSUFFICIENT FUNDS');
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);

        // The buyer gives up: the order is void, the stock is back, nobody is told.
        $sms = $this->fakeSms();
        app(Transitions::class)->cancelByBuyer($order->fresh());
        $order->refresh();
        $this->assertSame(PaymentStatus::Void, $order->payment_status);
        $this->assertSame(S::Cancelled, $order->merchantOrders->first()->status);
        $this->assertSame(10, ProductVariant::query()->where('sku', 'TF-POT')->value('qty'));
        $this->assertSame([], $sms->sent);
    }

    public function test_a_payment_for_the_wrong_amount_is_not_accepted(): void
    {
        $this->taxedMerchant();
        $order = $this->cardOrder();
        $id = $this->pay($order, 'paid', 100);

        $this->webhook('payment_paid', $id)->assertOk();
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);
    }

    public function test_the_webhook_refuses_a_wrong_token_or_mode(): void
    {
        $this->taxedMerchant();
        $order = $this->cardOrder();
        $id = $this->pay($order);

        $this->webhook('payment_paid', $id, token: 'wrong')->assertUnauthorized();
        $this->webhook('payment_paid', $id, token: '')->assertUnauthorized();
        $this->webhook('payment_paid', $id, live: true)->assertUnauthorized();
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);
        $this->assertSame(0, \DB::table('webhook_events')->count());

        $this->webhook('payment_paid', $id)->assertOk();
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_unpaid_orders_expire_and_a_late_payment_goes_back(): void
    {
        $this->taxedMerchant();
        $order = $this->cardOrder(3);
        $this->travel(31)->minutes();

        $this->artisan('orders:expire-payments')->assertSuccessful();
        $order->refresh();
        $this->assertSame(PaymentStatus::Void, $order->payment_status);
        $part = $order->merchantOrders->first();
        $this->assertSame(S::Cancelled, $part->status);
        $this->assertSame(Transitions::SYSTEM, $part->cancelled_by);
        $this->assertSame(10, ProductVariant::query()->where('sku', 'TF-POT')->value('qty'));

        // Paid anyway, after the cancel: all of it goes back by itself.
        $id = $this->pay($order);
        $this->webhook('payment_paid', $id)->assertOk();
        $refund = Refund::query()->sole();
        $this->assertSame(Refund::SUCCEEDED, $refund->status);
        $this->assertSame('542.800', $refund->amount);
        $this->assertNull($refund->merchant_order_id);
        $this->assertSame(PaymentStatus::Void, $order->fresh()->payment_status);
    }

    public function test_expiry_checks_moyasar_first_in_case_the_webhook_is_late(): void
    {
        $this->taxedMerchant();
        $order = $this->cardOrder();
        $id = $this->pay($order, 'initiated');
        app(CardPayments::class)->sync($id, $order);
        $this->remote[$id]['status'] = 'paid';
        $this->travel(31)->minutes();

        app(CardPayments::class)->expireDue();
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_cancelling_a_paid_shipment_refunds_it(): void
    {
        $merchant = $this->taxedMerchant();
        $order = $this->placeOrder(['TF-POT' => 1, 'TF-001' => 1], pay: PaymentMethod::Card);
        $this->webhook('payment_paid', $this->pay($order))->assertOk();
        $sms = $this->fakeSms();

        $part = $order->merchantOrders()->where('merchant_id', $merchant->id)->first();
        app(Transitions::class)->move($part, S::New, S::Cancelled, Transitions::MERCHANT, 'نفدت الكمية');

        $refund = Refund::query()->sole();
        $this->assertSame(Refund::SUCCEEDED, $refund->status);
        $this->assertSame($part->id, $refund->merchant_order_id);
        $this->assertSame('200.100', $refund->amount);
        $this->assertSame(20010, $this->remote['pay_1']['refunded']);
        $this->assertSame(PaymentStatus::PartiallyRefunded, $order->fresh()->payment_status);
        $this->assertStringContainsString('لبطاقتك', $sms->sent[0][1]);
    }

    public function test_the_admin_refunds_a_returned_shipment_within_what_is_left(): void
    {
        $this->taxedMerchant();
        $order = $this->cardOrder();
        $this->webhook('payment_paid', $this->pay($order))->assertOk();
        $part = $order->merchantOrders()->first();
        $this->admin();
        app(Transitions::class)->move($part, S::New, S::Shipped, Transitions::ADMIN);
        app(Transitions::class)->move($part->fresh(), S::Shipped, S::Delivered, Transitions::ADMIN);
        app(Transitions::class)->move($part->fresh(), S::Delivered, S::Returned, Transitions::ADMIN, 'مكسور');

        $page = Livewire::test(OrderShow::class, ['order' => $order->fresh()])
            ->call('askRefund', $part->id)
            ->assertSet('refundAmount', '200.10')
            ->set('refundAmount', '250')
            ->call('confirmRefund')
            ->assertHasErrors('refundAmount');

        $this->refundsFail = true;
        $page->set('refundAmount', '170.10')->set('refundReason', 'خصم تكلفة الإرجاع')->call('confirmRefund')->assertHasErrors('state');
        $failed = Refund::query()->sole();
        $this->assertSame(Refund::FAILED, $failed->status);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);

        $this->refundsFail = false;
        $page->call('retryRefund', $failed->id)->assertHasNoErrors();
        $this->assertSame(Refund::SUCCEEDED, $failed->fresh()->status);
        $this->assertSame(PaymentStatus::PartiallyRefunded, $order->fresh()->payment_status);
        $this->assertTrue(AdminLog::query()->where('action', 'order.refund')->exists());

        // 30.00 is left; more is refused.
        $page->call('askRefund', $part->id)->assertSet('refundAmount', '30.00')->set('refundAmount', '30.01')->call('confirmRefund')->assertHasErrors('refundAmount');
        $page->set('refundAmount', '30')->call('confirmRefund')->assertHasNoErrors();
        $this->assertSame(PaymentStatus::Refunded, $order->fresh()->payment_status);
    }

    public function test_shipping_with_a_carrier_and_tracking_number(): void
    {
        $merchant = $this->taxedMerchant();
        $order = $this->placeOrder(['TF-POT' => 1]);
        $part = $order->merchantOrders()->first();
        $sms = $this->fakeSms();
        $this->actingAs($merchant->users()->first(), 'merchant');

        $page = Livewire::test(MerchantOrderShow::class, ['part' => $part])
            ->call('move', $part->id, 'new', 'shipped')
            ->assertSet('askTo', 'shipped')
            ->set('carrier', 'سمسا')->set('trackingNumber', 'AB 12')
            ->call('confirmShip')
            ->assertHasErrors('trackingNumber');
        $this->assertSame(S::New, $part->fresh()->status);

        $page->set('trackingNumber', '2384756')->call('confirmShip')->assertHasNoErrors();
        $part->refresh();
        $this->assertSame(S::Shipped, $part->status);
        $this->assertSame(['سمسا', '2384756'], [$part->carrier, $part->tracking_number]);
        $this->assertStringContainsString('مع سمسا، رقم التتبع 2384756', end($sms->sent)[1]);

        $page->call('editTracking', $part->id)->set('trackingNumber', '999')->call('saveTracking')->assertHasNoErrors();
        $this->assertSame('999', $part->fresh()->tracking_number);

        $this->flushSession();
        session()->put('orders.seen', [$order->id]);
        $this->get(route('track', $order->number))->assertSee('شركة الشحن: سمسا — رقم التتبع: 999');
    }

    public function test_taqnyat_gets_the_number_in_international_form(): void
    {
        config(['services.taqnyat.token' => 'test-token', 'services.taqnyat.sender' => 'Farida']);
        Http::fake(['api.taqnyat.sa/*' => Http::sequence()
            ->push(['statusCode' => 201, 'messageId' => 1], 201)
            ->push(['statusCode' => 401, 'message' => 'invalid credentials information'], 401)]);

        (new TaqnyatSmsSender)->send('0512345678', 'مرحبا');

        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.taqnyat.sa/v1/messages'
            && $r->header('Authorization')[0] === 'Bearer test-token'
            && $r['recipients'] === ['966512345678'] && $r['body'] === 'مرحبا' && $r['sender'] === 'Farida');

        // A refused message throws, so the caller logs it and goes on.
        $this->expectException(\RuntimeException::class);
        (new TaqnyatSmsSender)->send('0512345678', 'مرحبا');
    }

    public function test_sign_in_codes_open_on_production_only_with_taqnyat(): void
    {
        $this->app['env'] = 'production';
        $this->assertFalse(app(PhoneCodes::class)->available());
        config(['services.sms.driver' => 'taqnyat']);
        $this->assertTrue(app(PhoneCodes::class)->available());
    }

    public function test_card_hides_without_keys_or_with_live_keys_off_production(): void
    {
        $this->assertTrue(PaymentMethod::Card->enabled());
        config(['services.moyasar.secret_key' => 'sk_live_example']);
        $this->assertFalse(PaymentMethod::Card->enabled());
        config(['services.moyasar.secret_key' => '']);
        $this->assertFalse(PaymentMethod::Card->enabled());
        $this->assertTrue(PaymentMethod::Cod->enabled());
    }

    public function test_the_merchant_hears_about_product_decisions(): void
    {
        $sms = $this->fakeSms();
        $merchant = $this->taxedMerchant();
        $product = $merchant->products()->first();
        $this->admin();

        ProductReview::suspend($product, 'صور غير واضحة');

        $this->assertSame([['0533333333', 'طلبات فريدة: انوقف منتج "قدر كبير". السبب في لوحتك.']], $sms->sent);
    }

    public function test_payouts_count_card_net_and_cash_commission_after_the_return_window(): void
    {
        $merchant = $this->taxedMerchant();
        $card = $this->cardOrder();
        $this->webhook('payment_paid', $this->pay($card))->assertOk();
        $cash = $this->placeOrder(['TF-POT' => 1]);
        $recent = $this->placeOrder(['TF-POT' => 1]);
        $this->admin();
        foreach ([$card, $cash] as $order) {
            $part = $order->merchantOrders()->first();
            app(Transitions::class)->move($part, S::New, S::Shipped, Transitions::ADMIN);
            app(Transitions::class)->move($part->fresh(), S::Shipped, S::Delivered, Transitions::ADMIN);
        }
        $this->travel(8)->days();
        $part = $recent->merchantOrders()->first();
        app(Transitions::class)->move($part, S::New, S::Shipped, Transitions::ADMIN);
        app(Transitions::class)->move($part->fresh(), S::Shipped, S::Delivered, Transitions::ADMIN);

        // 185.20 net for the card shipment, less 14.90 commission on the cash one.
        $page = Livewire::test(PayoutShow::class, ['merchant' => $merchant])
            ->assertViewHas('statement', fn ($s) => $s['balance'] === '170.300' && $s['waiting'] === '-14.900' && count($s['lines']) === 2)
            ->call('add')->assertSet('direction', MerchantPayout::TO_MERCHANT)->assertSet('amount', '170.30')
            ->set('reference', 'TRX-1')->call('save')->assertHasNoErrors()
            ->assertViewHas('statement', fn ($s) => $s['balance'] === '0.000');
        $this->assertTrue(AdminLog::query()->where('action', 'payout.created')->exists());

        $page->call('delete', MerchantPayout::query()->sole()->id);
        $this->assertSame(0, MerchantPayout::query()->count());
        $this->assertTrue(AdminLog::query()->where('action', 'payout.deleted')->exists());

        // The merchant sees its own statement, and the store's own shipments are never there.
        $this->flushSession();
        $this->actingAs($merchant->users()->first(), 'merchant');
        $this->get(route('merchant.payouts'))->assertOk();
        Livewire::test(MerchantPayouts::class)->assertViewHas('statement', fn ($s) => $s['balance'] === '170.300');
        $this->assertFalse(Payouts::summary()->contains(fn ($row) => $row['merchant']->is_owner));
    }
}
