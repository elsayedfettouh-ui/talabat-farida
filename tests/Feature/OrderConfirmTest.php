<?php

namespace Tests\Feature;

use App\Enums\MerchantOrderStatus as S;
use App\Livewire\Admin\OrderShow;
use App\Livewire\Merchant\OrderList as MerchantOrderList;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Merchant;
use App\Models\MerchantUser;
use App\Models\ProductVariant;
use App\Orders\PlaceOrder;
use App\Orders\Transitions;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/**
 * The store confirms a cash order with the buyer before any merchant sees it
 * (docs/15-pre-launch.md, part 20; D-405 to D-409, D-412, D-413).
 */
class OrderConfirmTest extends TestCase
{
    use MakesOrders;

    private function admin(): Admin
    {
        $admin = Admin::query()->firstWhere('email', 'boss@example.test') ?? Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->flushSession();
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $admin;
    }

    private function asMerchant(Merchant $merchant): MerchantUser
    {
        $user = $merchant->users()->where('is_primary', true)->sole();
        $this->flushSession();
        $this->actingAs($user, 'merchant');

        return $user;
    }

    public function test_the_merchant_sees_nothing_until_the_store_confirms(): void
    {
        $mail = $this->fakeMail();
        $pots = $this->taxedMerchant();
        $order = $this->placeOrder(['TF-POT' => 1]);
        $this->assertSame([S::New], $order->merchantOrders->pluck('status')->all());
        $this->assertSame(['sara@example.test'], array_column($mail->sent, 0), 'only the buyer hears of a new order');

        $this->asMerchant($pots);
        // By its link: a bare "1001" can turn up inside the page's random tokens.
        $this->get('/merchant/orders')->assertOk()->assertDontSee(route('merchant.orders.show', 1001));
        $this->get('/merchant/orders/1001')->assertNotFound();
        $this->get('/merchant/orders/1001/print')->assertNotFound();
        Livewire::test(MerchantOrderList::class)->set('tab', 'new')->assertViewHas('current', S::Confirmed);

        $this->admin();
        $this->get('/admin')->assertOk()->assertSee('بانتظار التأكيد');
        $this->get('/admin/orders/1001')->assertOk()
            ->assertSee(__('orders.confirm.title'))
            ->assertSee(__('orders.confirm.history_none'))
            ->assertSee('https://wa.me/201051234567?text=', false);

        Livewire::test(OrderShow::class, ['order' => $order])->call('confirmOrder')->assertHasNoErrors()->assertDontSee('wire:click="confirmOrder"', false);
        $part = $order->merchantOrders()->sole();
        $this->assertSame(S::Confirmed, $part->status);
        $this->assertNotNull($part->confirmed_at);
        $this->assertSame(['sara@example.test', 'pots@example.test'], array_column($mail->sent, 0));
        $log = AdminLog::query()->where('action', 'order.confirm')->sole();
        $this->assertSame([(string) $order->number, 'order'], [(string) $log->subject_id, $log->subject_type]);

        $this->asMerchant($pots);
        $this->get('/merchant/orders')->assertOk()->assertSee('1001');
        $this->get('/merchant/orders/1001')->assertOk()->assertSee(__('orders.moves.ready'))->assertDontSee(__('orders.moves.ship'));

        // The buyer sees the new step on the tracking page, without a merchant name.
        session()->put(PlaceOrder::SEEN, [$order->id]);
        $this->get('/track/1001')->assertOk()->assertSee('تم تأكيد الطلب')->assertDontSee('بيت القدور');
    }

    public function test_confirming_twice_or_after_a_cancel_is_refused(): void
    {
        $this->fakeMail();
        $this->taxedMerchant();
        $order = $this->placeOrder(['TF-POT' => 1]);
        $this->admin();
        $page = Livewire::test(OrderShow::class, ['order' => $order]);
        app(Transitions::class)->confirmOrder($order);

        $page->call('confirmOrder')->assertHasErrors('state')->assertSee(__('orders.changed'));
        $page->call('cancelUnreachable')->assertHasErrors('state');
        $this->assertSame(1, AdminLog::query()->where('action', 'order.confirm')->count());
        $this->assertSame(S::Confirmed, $order->merchantOrders()->sole()->status);
    }

    public function test_the_buyer_could_not_be_reached(): void
    {
        $mail = $this->fakeMail();
        $this->taxedMerchant();
        $order = $this->placeOrder(['TF-001' => 2, 'TF-POT' => 1]);
        $mail->sent = [];
        $this->admin();

        Livewire::test(OrderShow::class, ['order' => $order])->call('cancelUnreachable')->assertHasNoErrors();

        foreach ($order->merchantOrders()->get() as $part) {
            $this->assertSame([S::Cancelled, 'admin', 'تعذّر التواصل معك لتأكيد الطلب.'], [$part->status, $part->cancelled_by, $part->cancel_reason]);
            $this->assertNull($part->confirmed_at);
        }
        $this->assertSame(12, ProductVariant::query()->where('sku', 'TF-001')->value('qty'), 'the stock comes back');
        $this->assertSame(10, ProductVariant::query()->where('sku', 'TF-POT')->value('qty'));
        // Only the buyer hears of it: the merchants never saw the order.
        $this->assertSame([['sara@example.test', __('orders.notify.cancelled_unreachable.text', ['number' => 1001])]], $mail->sent);
        $this->assertSame('تعذّر التواصل معك لتأكيد الطلب.', AdminLog::query()->where('action', 'order.unreachable')->sole()->reason);
        $this->get('/admin/logs')->assertOk()->assertSee(__('admin.logs.actions')['order.unreachable']);
        session()->put(PlaceOrder::SEEN, [$order->id]);
        $this->get('/track/1001')->assertSee('سبب الإلغاء: تعذّر التواصل معك لتأكيد الطلب.');
    }

    public function test_the_buyer_cancels_and_only_merchants_who_saw_it_hear(): void
    {
        $mail = $this->fakeMail();
        $this->taxedMerchant();
        $order = $this->placeOrder(['TF-POT' => 1]);
        $mail->sent = [];
        $this->assertTrue($order->fresh()->cancellableByBuyer());
        app(Transitions::class)->cancelByBuyer($order);
        $this->assertSame(['sara@example.test'], array_column($mail->sent, 0));

        $second = $this->placeOrder(['TF-POT' => 1]);
        $this->confirm($second);
        $mail->sent = [];
        $this->assertTrue($second->fresh()->cancellableByBuyer(), 'a confirmed order is still before shipping');
        app(Transitions::class)->cancelByBuyer($second);
        $this->assertSame(['sara@example.test', 'pots@example.test'], array_column($mail->sent, 0));
    }

    public function test_a_correction_back_to_new_hides_it_from_the_merchant_again(): void
    {
        $this->fakeMail();
        $pots = $this->taxedMerchant();
        $order = $this->placeOrder(['TF-POT' => 1]);
        $this->confirm($order);
        $this->admin();
        $part = $order->merchantOrders()->sole();

        app(Transitions::class)->move($part, S::Confirmed, S::New, Transitions::ADMIN);
        $this->assertNull($part->fresh()->confirmed_at);
        $this->get('/admin/orders/1001')->assertSee(__('orders.confirm.title'));
        $this->asMerchant($pots);
        $this->get('/merchant/orders/1001')->assertNotFound();
    }

    public function test_the_box_shows_past_orders_on_the_same_phone(): void
    {
        $this->fakeMail();
        $this->taxedMerchant();
        $cancelled = $this->placeOrder(['TF-POT' => 1], '01055555555');
        $this->admin();
        app(Transitions::class)->cancelUnreachable($cancelled);
        $returned = $this->placeOrder(['TF-001' => 1], '01055555555');
        $this->confirm($returned);
        $part = $returned->merchantOrders()->sole();
        $part->forceFill(['status' => S::Returned, 'delivered_at' => now(), 'returned_at' => now()])->save();
        $this->placeOrder(['TF-006' => 1], '01055555555'); // still open: counted, neither cancelled nor returned
        $this->placeOrder(['TF-006' => 1], '01066666666'); // another phone
        $order = $this->placeOrder(['TF-001' => 1], '01055555555');

        $this->get('/admin/orders/'.$order->number)->assertOk()
            ->assertSee(__('orders.confirm.history', ['all' => 3, 'cancelled' => 1, 'returned' => 1]))
            ->assertSee('phistory danger', false)
            ->assertSee(route('admin.orders', ['q' => '01055555555']), false);
    }
}
