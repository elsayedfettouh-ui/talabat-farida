<?php

namespace Tests\Feature;

use App\Enums\MerchantOrderStatus as S;
use App\Livewire\Admin\ReturnRequests as AdminReturns;
use App\Livewire\ShipmentAfterSale;
use App\Models\Admin;
use App\Models\MerchantOrder;
use App\Models\ReturnRequest;
use App\Notifications\Inbox;
use App\Orders\Transitions;
use Illuminate\Notifications\DatabaseNotification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** Buyers' return requests (docs/15-pre-launch.md, part 29, D-457 to D-460). */
class ReturnRequestsTest extends TestCase
{
    use MakesOrders;

    private function admin(): Admin
    {
        $admin = Admin::query()->firstWhere('email', 'boss@example.test') ?? Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $admin;
    }

    /** A delivered shipment of the pot from "بيت القدور". */
    private function delivered(): MerchantOrder
    {
        $this->taxedMerchant();
        $part = $this->placeOrder(['TF-POT' => 2])->merchantOrders->sole();
        $this->confirm($part);
        $this->admin();
        app(Transitions::class)->move($part->fresh(), S::Confirmed, S::Shipped, Transitions::ADMIN);
        app(Transitions::class)->move($part->fresh(), S::Shipped, S::Delivered, Transitions::ADMIN);

        return $part->fresh('items', 'order');
    }

    private function ask(MerchantOrder $part, string $reason = 'damaged'): Testable
    {
        return Livewire::test(ShipmentAfterSale::class, ['number' => $part->order->number, 'partId' => $part->id])
            ->call('ask')->set('items', [(string) $part->items->first()->id])->set('reason', $reason)->set('note', 'الغطا مكسور')
            ->call('sendReturn');
    }

    public function test_the_buyer_asks_from_tracking_and_the_admins_hear_of_it(): void
    {
        $part = $this->delivered();

        $this->get('/track/'.$part->order->number)->assertOk()->assertSee('اطلب إرجاع')->assertSee('تنتهي مهلة الإرجاع بعد 14 يومًا.');
        $this->ask($part)->assertHasNoErrors()->assertDispatched('toast');

        $request = ReturnRequest::query()->sole();
        $this->assertSame([ReturnRequest::PENDING, [$part->items->first()->id], 'damaged', 'الغطا مكسور'],
            [$request->status, $request->items, $request->reason, $request->note]);
        $this->assertSame('notifications.admin.return_request', Inbox::of(Admin::query()->first())->first()->data['key']);
        $this->get('/track/'.$part->order->number)->assertSee('طلب الإرجاع لهذه الشحنة قيد المراجعة')->assertDontSee('اطلب إرجاع')->assertDontSee('بيت القدور');

        // One request waits per shipment.
        $this->ask($part)->assertHasErrors('return');
        $this->assertSame(1, ReturnRequest::query()->count());
    }

    public function test_the_form_needs_a_product_and_a_listed_reason(): void
    {
        $part = $this->delivered();

        Livewire::test(ShipmentAfterSale::class, ['number' => $part->order->number, 'partId' => $part->id])
            ->call('ask')->set('reason', 'because')->call('sendReturn')->assertHasErrors(['items', 'reason']);
        // A line of another shipment cannot be named.
        Livewire::test(ShipmentAfterSale::class, ['number' => $part->order->number, 'partId' => $part->id])
            ->call('ask')->set('items', ['999999'])->set('reason', 'other')->call('sendReturn')->assertHasErrors('return');
        $this->assertSame(0, ReturnRequest::query()->count());
    }

    public function test_no_request_after_the_window_or_before_delivery_or_for_another_buyer(): void
    {
        $part = $this->delivered();
        $this->travel(Transitions::RETURN_DAYS + 1)->days();
        $this->get('/track/'.$part->order->number)->assertDontSee('اطلب إرجاع');
        $this->ask($part)->assertHasErrors('return');

        $this->travelBack();
        $open = $this->placeOrder(['TF-POT' => 1])->merchantOrders->sole();
        $this->get('/track/'.$open->order->number)->assertDontSee('اطلب إرجاع');

        $other = $this->placeOrder(['TF-POT' => 1], '01059876543', forget: true)->merchantOrders->sole();
        Livewire::test(ShipmentAfterSale::class, ['number' => $other->order->number, 'partId' => $other->id])->assertStatus(404);
        $this->assertSame(0, ReturnRequest::query()->count());
    }

    public function test_approving_returns_the_shipment_and_tells_the_buyer_and_the_merchant(): void
    {
        $mail = $this->fakeMail();
        $part = $this->delivered();
        $this->ask($part);
        $mail->sent = [];

        $this->get('/admin/orders/'.$part->order->number)->assertSee('طلب إرجاع بانتظار الرد على هذه الشحنة.');
        Livewire::test(AdminReturns::class)->assertSee('الغطا مكسور')->assertSee('بيت القدور')
            ->call('approve', ReturnRequest::query()->sole()->id)->assertDispatched('toast');

        $this->assertSame([S::Returned, 'طلب المشتري: وصل تالفًا أو مكسورًا'], [$part->fresh()->status, $part->fresh()->return_reason]);
        $this->assertSame(ReturnRequest::APPROVED, ReturnRequest::query()->sole()->status);
        $this->assertSame(['pots@example.test', 'sara@example.test'], collect($mail->sent)->pluck(0)->sort()->values()->all());
        $this->assertStringContainsString('قبلنا طلب إرجاع شحنة من طلبك رقم '.$part->order->number, collect($mail->sent)->firstWhere(0, 'sara@example.test')[1]);
        $this->assertStringContainsString('سُجّلت شحنتك من الطلب رقم '.$part->order->number.' مرتجعة', collect($mail->sent)->firstWhere(0, 'pots@example.test')[1]);
        $this->get('/track/'.$part->order->number)->assertDontSee('اطلب إرجاع');
    }

    public function test_rejecting_needs_a_reason_the_buyer_sees_and_lets_them_ask_again(): void
    {
        $mail = $this->fakeMail();
        $part = $this->delivered();
        $this->ask($part);
        $mail->sent = [];
        $id = ReturnRequest::query()->sole()->id;

        Livewire::test(AdminReturns::class)->call('startReject', $id)->set('reason', 'قصير')->call('reject')->assertHasErrors('reason');
        Livewire::test(AdminReturns::class)->call('startReject', $id)->set('reason', 'الصور ما بتبينش كسر')->call('reject')->assertHasNoErrors();

        $this->assertSame([S::Delivered, ReturnRequest::REJECTED], [$part->fresh()->status, ReturnRequest::query()->sole()->status]);
        $this->assertSame([['sara@example.test', 'لم نقبل طلب إرجاع شحنة من طلبك رقم '.$part->order->number.'. السبب: الصور ما بتبينش كسر']], $mail->sent);
        $this->get('/track/'.$part->order->number)->assertSee('لم نقبل طلب الإرجاع السابق. السبب: الصور ما بتبينش كسر')->assertSee('اطلب إرجاع');
        $this->ask($part, 'other')->assertHasNoErrors();
        $this->assertSame(2, ReturnRequest::query()->count());
    }

    public function test_a_return_made_by_hand_tells_the_merchant_too(): void
    {
        $mail = $this->fakeMail();
        $part = $this->delivered();
        $mail->sent = [];

        app(Transitions::class)->move($part, S::Delivered, S::Returned, Transitions::ADMIN, 'رجعها على الباب');

        $this->assertSame(['pots@example.test'], collect($mail->sent)->pluck(0)->all());
        $this->assertSame('orders.notify.merchant_returned.title', DatabaseNotification::query()->latest('created_at')->first()->data['key']);
    }
}
