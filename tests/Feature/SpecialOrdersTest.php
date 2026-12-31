<?php

namespace Tests\Feature;

use App\Admin\EraseCustomer;
use App\Admin\StaleState;
use App\Enums\MerchantOrderStatus as M;
use App\Enums\SpecialRequestStatus as S;
use App\Livewire\Admin\OrderShow;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\SpecialRequestShow;
use App\Livewire\ShipmentAfterSale;
use App\Livewire\TrackOrder;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Customer;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Setting;
use App\Models\SpecialRequest;
use App\Models\StockMovement;
use App\Orders\PlaceOrder;
use App\Orders\Pricing;
use App\Orders\SalesReport;
use App\Orders\SpecialRefund;
use App\Orders\SpecialRequests;
use App\Orders\Transitions;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use RuntimeException;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** The deposit, the refund and the order of a special request (docs/15-pre-launch.md, part 58.9, D-553 to D-556). */
class SpecialOrdersTest extends TestCase
{
    use MakesOrders;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    private function request(array $values = []): SpecialRequest
    {
        return SpecialRequest::query()->create($values + [
            'number' => PlaceOrder::nextNumber(), 'item' => 'ماكينة قهوة ديلونجي', 'name' => 'أحمد علي', 'phone' => '01012345678', 'city' => 'الجيزة',
            'price' => '10499.000', 'deposit' => '5249.500', 'deposit_percent' => 50, 'status' => 'contacted',
        ])->fresh();
    }

    private function page(SpecialRequest $request): Testable
    {
        return Livewire::test(SpecialRequestShow::class, ['request' => $request->fresh()]);
    }

    private function paid(array $values = [], int $daysAgo = 0): SpecialRequest
    {
        return $this->request($values + ['status' => 'deposit', 'deposit_paid' => '5249.500', 'deposit_method' => 'instapay', 'deposit_paid_on' => now()->display()->subDays($daysAgo)->toDateString()]);
    }

    /** Arrived and turned into an order from its page. */
    private function converted(array $values = []): Order
    {
        $request = $this->paid($values + ['status' => 'arrived']);
        $this->page($request)->set('area', 'الدقي')->set('address', 'شارع التحرير، مبنى 5')->call('convert')->assertHasNoErrors();

        return Order::query()->where('number', $request->number)->sole();
    }

    private function step(Order $order, M $to): void
    {
        $part = $order->merchantOrders()->sole();
        app(Transitions::class)->move($part, $part->status, $to, Transitions::ADMIN, $to === M::Returned ? 'عيب صناعة' : null);
    }

    public function test_the_deposit_is_written_as_it_was_paid(): void
    {
        $request = $this->request();
        $page = $this->page($request)->assertSee('سجّل العربون')->call('askDeposit')
            ->assertSet('paid', '5249.50')->assertSet('paid_on', now()->display()->toDateString());
        $page->call('saveDeposit')->assertHasErrors('method')->set('method', 'cash')->call('saveDeposit')->assertHasErrors('method');
        $page->set('method', 'bank')->set('paid', '10499.01')->call('saveDeposit')->assertHasErrors('paid');
        $page->set('paid', '5000')->set('paid_on', now()->addDays(2)->toDateString())->call('saveDeposit')->assertHasErrors('paid_on');
        $this->assertSame(S::Contacted, $request->fresh()->status);

        $page->set('paid', '٥٠٠٠')->set('paid_on', now()->display()->toDateString())->call('saveDeposit')->assertHasNoErrors()->assertSee('تحويل بنكي');
        $request->refresh();
        $this->assertSame([S::Deposit, '5000.000', 'bank', '5499.000'], [$request->status, $request->deposit_paid, $request->deposit_method->value, $request->rest()]);
        $this->assertStringContainsString('استلمنا العربون 5000.00 ج.م', SpecialRequests::message($request));
        $this->assertSame('5000.00', AdminLog::query()->where('action', 'request.deposit')->sole()->changes['المبلغ المدفوع'][1]);

        // Written by mistake: one step back forgets it.
        $page->call('move', 'deposit', 'contacted')->assertHasNoErrors();
        $this->assertSame([null, null, null], [$request->fresh()->deposit_paid, $request->fresh()->deposit_method, $request->fresh()->deposit_paid_on]);
    }

    public function test_the_fee_goes_by_the_days_since_the_deposit(): void
    {
        foreach ([0 => ['0.000', '5249.500'], 3 => ['0.000', '5249.500'], 4 => ['524.950', '4724.550'], 7 => ['524.950', '4724.550'], 8 => ['1049.900', '4199.600'], 40 => ['1049.900', '4199.600']] as $days => $expected) {
            $back = SpecialRefund::of($this->paid(daysAgo: $days), SpecialRefund::CHANGED);
            $this->assertSame($expected, [$back['refund_fee'], $back['refund_due']], $days.' days');
        }
        // The store's reasons give it all back whatever the day, and the fee is never more than the deposit.
        foreach ([SpecialRefund::STORE, SpecialRefund::FAULTY] as $why) {
            $this->assertSame('5249.500', SpecialRefund::of($this->paid(daysAgo: 40), $why)['refund_due']);
        }
        $this->assertSame(['500.000', '0.000'], array_values(array_slice(SpecialRefund::of($this->paid(['deposit_paid' => '500.000'], 40), SpecialRefund::CHANGED), 1)));

        // A Cairo day, not a count of hours: paid late at night, the day after is one day.
        $this->travelTo(now()->display()->setTime(0, 30));
        $this->assertSame(0, SpecialRefund::percent(now()->display()->subDays(3)->toDateString(), SpecialRefund::DEFAULTS));
        $this->assertSame(5, SpecialRefund::percent(now()->display()->subDays(4)->toDateString(), SpecialRefund::DEFAULTS));
    }

    public function test_a_cancel_after_the_deposit_shows_and_keeps_what_goes_back(): void
    {
        $request = $this->paid(daysAgo: 5);
        $page = $this->page($request)->call('ask', 'cancel')
            ->assertSee('يُخصم 524.95 ج.م (5%)، ويُرد 4724.55 ج.م')->assertSee('يُرد العربون كاملاً: 5249.50 ج.م');
        $page->set('reason', 'المشتري غيّر رأيه')->call('cancelRequest')->assertHasErrors('why');
        $page->set('why', 'changed')->call('cancelRequest')->assertHasNoErrors()->assertSee('رددت المبلغ');

        $request->refresh();
        $this->assertSame([S::Cancelled, 5, '524.950', '4724.550', true], [$request->status, $request->refund_percent, $request->refund_fee, $request->refund_due, $request->refundWaits()]);
        $this->assertStringContainsString('خصمنا 524.95 ج.م مصاريف (5% من سعر المنتج)، ونرد لك 4724.55 ج.م.', SpecialRequests::message($request));
        $this->get('/admin/requests')->assertSee('بانتظار رد 4724.55');
        // It is not opened again: the money of the first time would be lost.
        $page->call('move', 'cancelled', 'new')->assertHasErrors('state');

        app(SpecialRequests::class)->find($request->number, $request->phone);
        $this->get('/request/'.$request->number)->assertOk()->assertSee('ونرد لك 4724.55 ج.م.')->assertDontSee('رددنا لك المبلغ');
        $page->call('refunded')->assertHasNoErrors()->assertSee('رُد في')->call('refunded')->assertHasErrors('state');
        $this->assertFalse($request->fresh()->refundWaits());
        $this->get('/request/'.$request->number)->assertSee('رددنا لك المبلغ');
        $this->get('/admin/logs')->assertOk()->assertSee('رد عربون طلب خاص');
    }

    public function test_a_full_refund_says_so(): void
    {
        $request = $this->paid(['status' => 'bought'], 20);
        $this->page($request)->call('ask', 'cancel')->set('reason', 'تأخر الوصول عن المدة')->set('why', 'store')->call('cancelRequest')->assertHasNoErrors();
        $this->assertStringContainsString('نرد لك العربون كاملاً: 5249.50 ج.م.', SpecialRequests::message($request->fresh()));
    }

    public function test_it_becomes_an_order_less_the_deposit(): void
    {
        $request = $this->paid(['status' => 'bought']);
        $this->page($request)->assertDontSee('حوّله إلى طلب شحن')->call('convert')->assertHasErrors();
        $request->forceFill(['status' => 'arrived'])->save();
        $this->assertStringContainsString('أرسل لنا العنوان بالتفصيل', SpecialRequests::message($request->fresh()));

        $fee = Governorate::openNamed('الجيزة')->shipping_fee;
        $page = $this->page($request)->assertSee('حوّله إلى طلب شحن')->call('convert')->assertHasErrors(['area', 'address']);
        $page->set('area', 'الدقي')->set('address', 'شارع التحرير، مبنى 5')->set('note', 'بعد 5')->call('convert')->assertHasNoErrors()->assertSee('افتح الطلب رقم '.$request->number);

        $order = Order::query()->where('number', $request->number)->sole();
        $part = $order->merchantOrders->sole();
        $this->assertSame([$order->id, S::Arrived], [$request->fresh()->order_id, $request->fresh()->status]);
        $this->assertSame([M::Confirmed, true, '10499.000', $fee, '5249.500'], [$part->status, $part->merchant->is_owner, $part->subtotal, $part->shipping_fee, $part->deposit]);
        $total = bcadd('10499.000', $fee, 3);
        $this->assertSame([$total, bcsub($total, '5249.500', 3), bcsub($total, '5249.500', 3)], [$order->total, $part->due(), $order->liveTotal()]);
        $item = $part->items->sole();
        $this->assertSame(['ماكينة قهوة ديلونجي', 'SR-'.$request->number, 1, null, '10499.000'], [$item->product_name, $item->sku, $item->qty, $item->product_id, $item->line_total]);
        $this->assertStringContainsString('جاهز للتوصيل إلى: الجيزة، الدقي، شارع التحرير، مبنى 5', SpecialRequests::message($request->fresh()));
        $this->assertStringContainsString('بعد خصم العربون 5249.50 ج.م', SpecialRequests::message($request->fresh()));

        // Once only, and nothing on the request moves by hand any more.
        $page->call('convert')->assertHasErrors('state')->call('move', 'arrived', 'bought')->assertHasErrors('state');
        $this->assertSame(1, Order::query()->where('number', $request->number)->count());

        // Every page that shows an order shows this one.
        $due = bcsub($total, '5249.500', 2);
        $this->get('/admin/orders')->assertOk()->assertSee((string) $order->number);
        $this->get('/admin/orders/'.$order->number)->assertOk()->assertSee('افتح الطلب الخاص')->assertSee('العربون المدفوع')->assertSee('المطلوب عند الاستلام')->assertSee($due);
        $this->get(route('admin.orders.print', $order->number))->assertOk()->assertSee('العربون المدفوع')->assertSee($due);
    }

    public function test_the_buyer_follows_it_under_the_same_number(): void
    {
        $order = $this->converted();
        $this->flushSession();
        $this->get('/track/'.$order->number)->assertOk()->assertDontSee('ماكينة قهوة');
        Livewire::test(TrackOrder::class)->set('no', (string) $order->number)->set('phone', $order->phone)->call('track')->assertRedirect(route('track', $order->number));
        $this->get('/track/'.$order->number)->assertOk()->assertSee('ماكينة قهوة')->assertSee('العربون المدفوع')->assertSee('المطلوب عند الاستلام')->assertDontSee('إلغاء الطلب</button>', false);

        // Whoever knew the request only is taken to the order.
        $this->flushSession();
        app(SpecialRequests::class)->find($order->number, $order->phone);
        $this->get('/request/'.$order->number)->assertRedirect(route('track', $order->number));
        $this->get('/track/'.$order->number)->assertOk()->assertSee('ماكينة قهوة');
        $this->get('/en/track/'.$order->number)->assertOk()->assertSee('Deposit paid')->assertSee('To pay on delivery');
    }

    public function test_the_request_follows_its_order_to_the_door(): void
    {
        $order = $this->converted();
        $request = $order->specialRequest;
        foreach ([M::Ready, M::Shipped] as $to) {
            $this->step($order, $to);
            $this->assertSame(S::Arrived, $request->fresh()->status);
        }
        $this->step($order, M::Delivered);
        $this->assertSame(S::Delivered, $request->fresh()->status);
        $this->assertArrayHasKey('delivered', $request->fresh()->dates);
        $this->step($order, M::Shipped);
        $this->assertSame([S::Arrived, false], [$request->fresh()->status, isset($request->fresh()->dates['delivered'])]);
        $this->step($order, M::Delivered);

        // In the sales of the day, with its line under its own name.
        [$from, $to] = [now()->display()->startOfDay(), now()->display()->endOfDay()];
        $sum = SalesReport::build($from, $to)['sum'];
        $this->assertSame([1, '10499.000'], [$sum['delivered'], $sum['subtotal']]);
        $row = SalesReport::products($from, $to)[0];
        $this->assertSame([null, 'SR-'.$order->number, 1, '10499.000'], [$row['variant_id'], $row['sku'], $row['sold'], $row['amount']]);
        $this->get('/admin/reports?by=product')->assertOk();
    }

    public function test_its_order_is_cancelled_from_the_request_only(): void
    {
        $order = $this->converted();
        $part = $order->merchantOrders->sole();
        $this->assertFalse($order->cancellableByBuyer());
        $this->assertNotContains(M::Cancelled, Transitions::next($part, Transitions::ADMIN));
        $this->assertNotContains(M::New, Transitions::next($part, Transitions::ADMIN));
        foreach ([fn () => app(Transitions::class)->move($part, M::Confirmed, M::Cancelled, Transitions::ADMIN, 'سبب'), fn () => app(Transitions::class)->cancelByBuyer($order)] as $try) {
            try {
                $try();
                $this->fail('The deposit must be settled first.');
            } catch (StaleState) {
                $this->assertSame(M::Confirmed, $part->fresh()->status);
            }
        }
        Livewire::test(OrderShow::class, ['order' => $order])->call('move', $part->id, 'confirmed', 'cancelled')->set('reason', 'سبب واضح')->call('confirmReason')->assertHasErrors('state');

        $this->step($order, M::Ready);
        $this->step($order, M::Shipped);
        $request = $order->specialRequest;
        $this->page($request)->call('ask', 'cancel')->set('reason', 'رفض الاستلام')->set('why', 'changed')->call('cancelRequest')->assertHasNoErrors();
        $this->assertSame([M::Cancelled, S::Cancelled, '5249.500'], [$part->fresh()->status, $request->fresh()->status, $request->fresh()->refund_due]);
        $this->assertSame('0.000', $order->fresh()->liveTotal());

        app(SpecialRequests::class)->find($request->number, $request->phone);
        $this->get('/request/'.$request->number)->assertRedirect();
        $this->get('/track/'.$request->number)->assertOk()->assertSee('رفض الاستلام')->assertSee('نرد لك العربون كاملاً: 5249.50 ج.م.');
    }

    public function test_a_store_product_keeps_its_line_and_the_stock_is_not_touched(): void
    {
        $product = Product::query()->visible()->where('has_variants', false)->whereHas('merchant', fn ($q) => $q->where('is_owner', true))->orderBy('id')->firstOrFail();
        $product->forceFill(['weight' => '4.000', 'length' => null, 'width' => null, 'height' => null])->save();
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['qty' => 0])->save();
        $moves = StockMovement::query()->count();
        Governorate::query()->where('name', 'الجيزة')->update(['shipping_fee' => '50.000', 'extra_kg_fee' => '10.000']);

        $order = $this->converted(['product_variant_id' => $variant->id, 'qty' => 2, 'item' => $product->name.' × 2', 'price' => '9000.000', 'deposit' => '4500.000', 'deposit_paid' => '4500.000']);
        $part = $order->merchantOrders->sole();
        $item = $part->items->sole();
        $this->assertSame([$product->id, $variant->id, $product->name, $variant->sku, 2, '4500.000', '9000.000'], [$item->product_id, $item->product_variant_id, $item->product_name, $item->sku, $item->qty, $item->unit_price, $item->line_total]);
        // 8 kg: 5 in the price, 3 over it.
        $this->assertSame(['8.000', '80.000', '4580.000'], [$part->shipping_weight, $part->shipping_fee, $part->due()]);

        $this->page($order->specialRequest)->call('ask', 'cancel')->set('reason', 'وصل مكسوراً')->set('why', 'faulty')->call('cancelRequest')->assertHasNoErrors();
        $this->assertSame([0, $moves], [$variant->fresh()->qty, StockMovement::query()->count()]);
    }

    public function test_free_delivery_the_weight_and_a_closed_governorate(): void
    {
        Governorate::query()->where('name', 'الجيزة')->update(['shipping_fee' => '50.000', 'extra_kg_fee' => '10.000']);
        $free = $this->converted(['free_delivery' => true]);
        $part = $free->merchantOrders->sole();
        $this->assertSame(['0.000', '50.000', '10499.000', '5249.500'], [$part->shipping_fee, $part->shipping_waived, $free->total, $free->liveTotal()]);
        $this->assertTrue($free->shipsFree());

        $request = $this->paid(['status' => 'arrived']);
        $page = $this->page($request)->assertSee('5299.50')->set('weight', '٧٫٥')->assertSet('weight', '7.5')->assertSee('5329.50');
        $page->set('area', 'الدقي')->set('address', 'شارع التحرير، مبنى 5')->set('weight', 'كتير')->call('convert')->assertHasErrors('weight');
        Governorate::query()->where('name', 'الجيزة')->update(['is_active' => false]);
        $page->set('weight', '')->assertSee('التوصيل مغلق إلى الجيزة الآن')->call('convert')->assertHasErrors('state');
        $this->assertNull($request->fresh()->order_id);
    }

    public function test_the_tax_is_taken_out_of_the_price_the_buyer_agreed_to(): void
    {
        foreach (['14.00', '15.00', '7.50'] as $rate) {
            foreach ([1, 7, 99, 14900, 171350, 1049900] as $base) {
                $this->assertSame(Pricing::tax($base, $rate), Pricing::taxInside($base + Pricing::tax($base, $rate), $rate));
            }
        }
        Setting::write('tax_rate', '14.00');
        Product::query()->whereHas('merchant', fn ($q) => $q->where('is_owner', true))->firstOrFail()->merchant->forceFill(['tax_enabled' => true, 'vat_number' => '123456789'])->save();
        Governorate::query()->where('name', 'الجيزة')->update(['shipping_fee' => '50.000']);

        $order = $this->converted(['price' => '1140.000', 'deposit' => '570.000', 'deposit_paid' => '570.000']);
        $this->assertSame(['1000.000', '50.000', '147.000', '1197.000', '627.000'], [$order->subtotal, $order->shipping_total, $order->tax_total, $order->total, $order->liveTotal()]);
        $this->assertSame('1140.000', $order->itemsShown());
    }

    public function test_a_sound_product_is_not_returned_for_a_change_of_mind(): void
    {
        $order = $this->converted();
        foreach ([M::Ready, M::Shipped, M::Delivered] as $to) {
            $this->step($order, $to);
        }
        app(SpecialRequests::class)->find($order->number, $order->phone);
        $this->get('/request/'.$order->number);
        $part = $order->merchantOrders()->sole();
        $form = Livewire::test(ShipmentAfterSale::class, ['number' => $order->number, 'partId' => $part->id])->call('ask')
            ->assertSee('وصل تالفًا أو مكسورًا')->assertDontSee('غيرت رأيي')->set('items', [$part->items->sole()->id]);
        $form->set('reason', 'changed_mind')->call('sendReturn')->assertHasErrors('reason');
        $form->set('reason', 'damaged')->call('sendReturn')->assertHasNoErrors();
        $this->assertSame(1, ReturnRequest::query()->count());

        // Every other order keeps it.
        $usual = $this->placeOrder(['TF-001' => 1])->merchantOrders->first();
        $this->assertContains('changed_mind', ReturnRequest::reasons($usual));
    }

    public function test_the_store_may_still_take_one_back_like_any_order(): void
    {
        $order = $this->converted();
        foreach ([M::Ready, M::Shipped, M::Delivered] as $to) {
            $this->step($order, $to);
        }
        $part = $order->merchantOrders()->sole();
        $this->assertContains(M::Returned, Transitions::next($part, Transitions::ADMIN));
        Livewire::test(OrderShow::class, ['order' => $order])->call('move', $part->id, 'delivered', 'returned')->set('reason', 'المشتري غيّر رأيه ووافقنا')->call('confirmReason')->assertHasNoErrors();
        $this->assertSame([M::Returned, 'المشتري غيّر رأيه ووافقنا', S::Delivered], [$part->fresh()->status, $part->fresh()->return_reason, $order->specialRequest->fresh()->status]);
        $this->assertSame('0.000', $order->fresh()->liveTotal());

        [$from, $to] = [now()->display()->startOfDay(), now()->display()->endOfDay()];
        $this->assertSame([1, 1], [SalesReport::build($from, $to)['sum']['returned'], SalesReport::products($from, $to)[0]['returned']]);
        $this->get('/admin/orders/'.$order->number)->assertOk()->assertSee('مرتجع');
        $this->get('/admin/requests/'.$order->number)->assertOk();
    }

    public function test_the_buyer_reads_the_rules_before_paying(): void
    {
        foreach (['/request' => ['id="cancel"', 'خلال 3 أيام من دفع العربون: نرد لك العربون كاملاً.', 'من اليوم 4 إلى اليوم 7: نخصم 5%', 'بعد اليوم 7: نخصم 10%', 'لا يُرجع المنتج السليم'],
            '/en/request' => ['Within 3 days of paying the deposit', 'From day 4 to day 7: we keep 5%', 'After day 7: we keep 10%'],
            '/returns' => ['المنتجات حسب الطلب من الخليج', url('/request').'#cancel'],
            '/en/returns' => ['Products on request from the Gulf']] as $path => $texts) {
            $page = $this->get($path)->assertOk();
            foreach ($texts as $text) {
                $page->assertSee($text, false);
            }
        }
        $message = SpecialRequests::message($this->request());
        foreach (['خلال 3 أيام من الدفع: يرجع لك', 'من اليوم 4 إلى 7: يرجع لك', '(خصم 5% من سعر المنتج)', 'بعد اليوم 7: يرجع لك', '(خصم 10% من سعر المنتج)', 'المنتج السليم لا يُسترجع', url('/request#cancel'), 'هل تؤكد الطلب؟'] as $part) {
            $this->assertStringContainsString($part, $message);
        }

        $product = Product::query()->visible()->where('has_variants', false)->whereHas('merchant', fn ($q) => $q->where('is_owner', true))->orderBy('id')->firstOrFail();
        $this->get('/products/'.$product->id)->assertSee('MerchantReturnPolicy', false)->assertDontSee('#cancel', false);
        $product->forceFill(['on_request' => true])->save();
        $product->variants()->update(['qty' => 0]);
        $this->app->forgetScopedInstances();
        $this->get('/products/'.$product->id)->assertSee('الإلغاء والاسترجاع:')->assertSee('#cancel', false)->assertDontSee('MerchantReturnPolicy', false);
    }

    public function test_the_terms_are_in_the_settings_and_a_request_keeps_its_own(): void
    {
        $old = $this->request(['price' => null, 'deposit' => null, 'deposit_percent' => null]);
        $this->page($old)->set('price', '10000')->call('savePrice')->assertHasNoErrors();

        $form = Livewire::test(Settings::class)->assertSet('special_refund_free_days', '3')->assertSet('special_refund_mid_days', '7')
            ->assertSet('special_refund_mid_percent', '5')->assertSet('special_refund_late_percent', '10')->assertSee('آخر يوم للخصم الأول');
        $form->set('special_refund_free_days', '0')->call('save')->assertHasErrors('special_refund_free_days');
        $form->set('special_refund_free_days', '7')->call('save')->assertHasErrors('special_refund_mid_days')->assertSee('اكتب يوماً بعد أيام استرداد العربون كاملاً');
        $form->set('special_refund_free_days', '٢')->set('special_refund_mid_days', '14')->set('special_refund_mid_percent', '20')->call('save')->assertHasErrors('special_refund_late_percent');
        $form->set('special_refund_mid_percent', '٨%')->set('special_refund_late_percent', '12')->call('save')->assertHasNoErrors();
        $this->assertSame(['free' => 2, 'to' => 14, 'mid' => 8, 'late' => 12], SpecialRefund::current());
        $this->assertSame(['5', '8'], AdminLog::query()->where('action', 'settings.update')->latest('id')->firstOrFail()->changes['نسبة الخصم الأول %']);

        // Every text says the new ones.
        $this->get('/request')->assertSee('خلال يومين من دفع العربون: نرد لك العربون كاملاً.')->assertSee('من اليوم 3 إلى اليوم 14: نخصم 8%')->assertSee('بعد اليوم 14: نخصم 12%');
        $this->get('/en/request')->assertSee('Within 2 days of paying the deposit');
        $new = $this->request(['price' => null, 'deposit' => null, 'deposit_percent' => null]);
        $this->page($new)->set('price', '10000')->call('savePrice')->assertHasNoErrors();
        foreach (['خلال يومين من الدفع: يرجع لك 5000.00', 'من اليوم 3 إلى 14: يرجع لك 4200.00', '(خصم 8% من سعر المنتج)', 'بعد اليوم 14: يرجع لك 3800.00', '(خصم 12% من سعر المنتج)'] as $part) {
            $this->assertStringContainsString($part, SpecialRequests::message($new->fresh()));
        }

        // The one priced before keeps what it was offered with: in the message, on its page and in the refund.
        foreach (['خلال 3 أيام من الدفع: يرجع لك 5000.00', 'من اليوم 4 إلى 7: يرجع لك 4500.00', '(خصم 5% من سعر المنتج)', 'بعد اليوم 7: يرجع لك 4000.00'] as $part) {
            $this->assertStringContainsString($part, SpecialRequests::message($old->fresh()));
        }
        foreach ([$old, $new] as $request) {
            $this->page($request)->call('askDeposit')->set('method', 'wallet')->call('saveDeposit')->assertHasNoErrors();
        }
        app(SpecialRequests::class)->find($old->number, $old->phone);
        $this->get('/request/'.$old->number)->assertSee('من اليوم 4 إلى اليوم 7: نخصم 5%')->assertDontSee('نخصم 8%');
        $this->travel(5)->days();
        $this->assertSame([5, 8], [SpecialRefund::of($old->fresh(), 'changed')['refund_percent'], SpecialRefund::of($new->fresh(), 'changed')['refund_percent']]);
        $this->travel(5)->days();
        $this->assertSame([10, 8], [SpecialRefund::of($old->fresh(), 'changed')['refund_percent'], SpecialRefund::of($new->fresh(), 'changed')['refund_percent']]);

        // Priced again before the deposit, it takes the terms of the day.
        $again = $this->request(['refund_terms' => SpecialRefund::DEFAULTS]);
        $this->page($again)->set('price', '10000')->call('savePrice');
        $this->assertSame(14, SpecialRefund::termsOf($again->fresh())['to']);
    }

    public function test_the_days_read_right_in_arabic(): void
    {
        foreach ([1 => 'يوم واحد', 2 => 'يومين', 3 => '3 أيام', 10 => '10 أيام', 11 => '11 يوماً', 30 => '30 يوماً'] as $n => $text) {
            $this->assertSame($text, trans_choice('special.policy.days', $n, ['n' => $n]));
        }
    }

    public function test_a_buyer_waiting_for_a_refund_is_not_erased(): void
    {
        $buyer = Customer::query()->forceCreate(['email' => 'sara@example.test', 'google_id' => 'g', 'name' => 'سارة أحمد', 'phone' => '01012345678']);
        $request = $this->paid(['customer_id' => $buyer->id]);
        $this->page($request)->call('ask', 'cancel')->set('reason', 'غيّر رأيه')->set('why', 'changed')->call('cancelRequest');
        try {
            EraseCustomer::run($buyer);
            $this->fail('Money is still owed.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString((string) $request->number, $e->getMessage());
        }
        $this->page($request)->call('refunded');
        EraseCustomer::run($buyer->fresh());
        $this->assertNull($request->fresh());
    }
}
