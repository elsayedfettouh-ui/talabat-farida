<?php

namespace Tests\Feature;

use App\Admin\StaleState;
use App\Enums\MerchantOrderStatus as S;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Order;
use App\Orders\PlaceOrder;
use App\Orders\Transitions;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** "Packed", between "confirmed" and "shipped" (docs/15-pre-launch.md, part 50, D-535). */
class OrderReadyTest extends TestCase
{
    use MakesOrders;

    private function boss(): void
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    /** The buyer's page, opened by the browser that placed the order. */
    private function track(Order $order): string
    {
        return $this->withSession([PlaceOrder::SEEN => [$order->id]])->get('/track/'.$order->number)->assertOk()->getContent();
    }

    public function test_an_order_is_packed_then_shipped_and_only_shipping_is_emailed(): void
    {
        $mail = $this->fakeMail();
        $this->boss();
        $order = $this->placeOrder(['TF-001' => 1]);
        $part = $order->merchantOrders->sole();
        $this->confirm($part);
        $mail->sent = [];
        $move = fn (S $from, S $to) => app(Transitions::class)->move($part->fresh(), $from, $to, Transitions::ADMIN);

        try {
            $move(S::Confirmed, S::Shipped);
            $this->fail('Shipped before it was packed');
        } catch (StaleState $e) {
            $this->assertSame(__('orders.not_allowed'), $e->getMessage());
        }

        $move(S::Confirmed, S::Ready);
        $this->assertNotNull($part->fresh()->ready_at);
        $this->assertSame([], $mail->sent, 'no email for the packing step');
        $this->assertSame(1, AdminLog::query()->where('action', 'order.ready')->count());
        $this->assertStringContainsString('تم التجهيز', $this->track($order));

        $move(S::Ready, S::Shipped);
        $this->assertSame([__('orders.notify.shipped.text', ['number' => $order->number])], array_column($mail->sent, 1));
    }

    public function test_the_buyer_cancels_until_it_is_packed_and_the_store_after_that_too(): void
    {
        $this->boss();
        $order = $this->placeOrder(['TF-001' => 1]);
        $part = $order->merchantOrders->sole();
        $this->confirm($part);
        $this->assertTrue($order->fresh()->cancellableByBuyer());

        $this->ready($part);
        $this->assertFalse($order->fresh()->cancellableByBuyer());
        try {
            app(Transitions::class)->cancelByBuyer($order->fresh());
            $this->fail('The buyer cancelled a packed order');
        } catch (StaleState) {
            $this->assertSame(S::Ready, $part->fresh()->status);
        }

        app(Transitions::class)->move($part->fresh(), S::Ready, S::Cancelled, Transitions::ADMIN, 'بطلب المشتري');
        $this->assertSame(S::Cancelled, $part->fresh()->status);
    }

    public function test_an_order_shipped_before_this_step_shows_no_date_for_it(): void
    {
        $order = $this->placeOrder(['TF-001' => 1]);
        $order->merchantOrders()->update(['status' => S::Shipped->value, 'confirmed_at' => now(), 'shipped_at' => now(), 'ready_at' => null]);

        $html = $this->track($order);
        $this->assertMatchesRegularExpression('/<strong>تم التجهيز<\/strong>\s*<span class="small muted num"><\/span>/u', $html);
        // Only "delivered" is still to come.
        $this->assertSame(1, substr_count($html, 'لم يتم بعد'));
    }
}
