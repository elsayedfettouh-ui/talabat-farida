<?php

namespace Tests\Feature;

use App\Enums\MerchantOrderStatus;
use App\Livewire\Admin\Settings;
use App\Mail\StoreMessage;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\ReturnRequest;
use App\Models\Setting;
use App\Orders\OrderAlerts;
use App\Orders\ReturnRequests;
use App\Orders\Transitions;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** Emails to the store: a new order, a buyer's cancel and a return request (docs/14-egypt.md, part 4, D-520, D-521). */
class OrderAlertsTest extends TestCase
{
    use MakesOrders;

    public function test_every_address_hears_of_a_new_order_once(): void
    {
        Setting::write(OrderAlerts::KEY, 'info@example.test, boss@example.test');
        Mail::fake();
        $order = $this->placeOrder(['TF-001' => 1]);

        // One to the buyer and one to each address, not together.
        Mail::assertQueued(StoreMessage::class, 3);
        foreach (['info@example.test', 'boss@example.test'] as $email) {
            Mail::assertQueued(StoreMessage::class, fn (StoreMessage $m) => count($m->to) === 1 && $m->hasTo($email)
                && $m->title === 'طلب جديد رقم '.$order->number
                && str_contains($m->lines[0], 'الجيزة') && str_contains($m->lines[0], 'ج.م')
                && ! str_contains($m->lines[0], $order->phone) && ! str_contains($m->lines[0], $order->name)
                && $m->url === route('admin.orders.show', $order->number) && $m->button === 'افتح الطلب');
        }
        Mail::assertQueued(StoreMessage::class, fn (StoreMessage $m) => $m->hasTo('sara@example.test') && str_contains($m->title, 'استلمنا طلبك'));

        // Later steps are not sent to them.
        $this->actingAs(Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']), 'admin');
        Mail::fake();
        app(Transitions::class)->confirmOrder($order->fresh());
        Mail::assertNotQueued(StoreMessage::class, fn (StoreMessage $m) => $m->hasTo('info@example.test'));
    }

    public function test_a_cancel_by_the_buyer_and_a_return_request_reach_the_store(): void
    {
        Setting::write(OrderAlerts::KEY, 'info@example.test');
        $order = $this->placeOrder(['TF-001' => 1]);
        Mail::fake();
        app(Transitions::class)->cancelByBuyer($order->fresh());
        Mail::assertQueued(StoreMessage::class, fn (StoreMessage $m) => $m->hasTo('info@example.test')
            && $m->title === 'ألغى المشتري الطلب رقم '.$order->number && $m->url === route('admin.orders.show', $order->number)
            && ! str_contains($m->lines[0], $order->phone) && ! str_contains($m->lines[0], $order->name));
        Mail::assertQueued(StoreMessage::class, 2); // and the buyer's own

        $order = $this->placeOrder(['TF-001' => 1]);
        $part = $order->merchantOrders()->sole();
        $part->forceFill(['status' => MerchantOrderStatus::Delivered, 'confirmed_at' => now(), 'delivered_at' => now()])->save();
        Mail::fake();
        app(ReturnRequests::class)->ask($order->fresh(), $part->id, $part->items()->pluck('id')->all(), ReturnRequest::REASONS[0], 'ملاحظة خاصة');
        Mail::assertQueued(StoreMessage::class, 1);
        Mail::assertQueued(StoreMessage::class, fn (StoreMessage $m) => $m->hasTo('info@example.test')
            && $m->title === 'طلب إرجاع جديد للطلب رقم '.$order->number && $m->url === route('admin.returns')
            && str_contains($m->lines[0], ReturnRequest::sole()->reasonLabel()) && ! str_contains($m->lines[0], 'ملاحظة خاصة'));
    }

    public function test_a_cancel_by_the_store_sends_it_nothing(): void
    {
        Setting::write(OrderAlerts::KEY, 'info@example.test');
        $order = $this->placeOrder(['TF-001' => 1]);
        $this->actingAs(Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']), 'admin');
        Mail::fake();
        app(Transitions::class)->cancelUnreachable($order->fresh());
        Mail::assertNotQueued(StoreMessage::class, fn (StoreMessage $m) => $m->hasTo('info@example.test'));
    }

    public function test_no_address_means_no_email(): void
    {
        Mail::fake();
        $this->placeOrder(['TF-001' => 1]);
        Mail::assertQueued(StoreMessage::class, 1);
        Mail::assertQueued(StoreMessage::class, fn (StoreMessage $m) => $m->hasTo('sara@example.test'));
    }

    public function test_the_addresses_are_set_in_the_settings_page(): void
    {
        $boss = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($boss, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        Livewire::test(Settings::class)->assertSet('order_alert_emails', '')
            ->set('order_alert_emails', 'Info@Example.test، not-an-email')->call('save')
            ->assertHasErrors('order_alert_emails')->assertSee('هذا البريد غير صحيح: not-an-email')
            ->set('order_alert_emails', 'a@x.test b@x.test c@x.test d@x.test e@x.test f@x.test')->call('save')->assertHasErrors('order_alert_emails')
            ->set('order_alert_emails', " Info@Example.test،  boss@example.test;\ninfo@example.test ")->call('save')
            ->assertHasNoErrors()->assertSet('order_alert_emails', 'info@example.test, boss@example.test');
        $this->assertSame(['info@example.test', 'boss@example.test'], OrderAlerts::emails());
        $this->assertSame([null, 'info@example.test, boss@example.test'], AdminLog::where('action', 'settings.update')->sole()->changes['البريد الذي تصله الطلبات']);

        Livewire::test(Settings::class)->set('order_alert_emails', '')->call('save')->assertHasNoErrors();
        $this->assertSame([], OrderAlerts::emails());
    }
}
