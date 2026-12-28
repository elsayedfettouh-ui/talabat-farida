<?php

namespace Tests\Feature;

use App\Account\Customer;
use App\Enums\MerchantOrderStatus as S;
use App\Livewire\TrackOrder;
use App\Orders\Transitions;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** Order tracking (D-014, docs/05-storefront.md part 4, docs/06-orders.md part 8). */
class TrackTest extends TestCase
{
    use MakesOrders;

    public function test_form_shows_and_number_is_prefilled(): void
    {
        $this->get('/track')->assertOk()->assertSee('تتبع الطلب')->assertSee('noindex', false);
        $this->get('/track/1000')->assertOk()->assertSee('value', false);
        Livewire::test(TrackOrder::class, ['no' => '1000'])->assertSet('no', '1000');
        $this->get('/track/abc')->assertNotFound();
    }

    public function test_fields_are_checked(): void
    {
        Livewire::test(TrackOrder::class)
            ->set('no', '12a')
            ->set('phone', '12')
            ->call('track')
            ->assertHasErrors(['no', 'phone'])
            ->assertSee('أدخل رقم الطلب بالأرقام.');
    }

    public function test_wrong_pair_gets_one_message(): void
    {
        $this->placeOrder(['TF-001' => 1], '01012345678', forget: true);

        Livewire::test(TrackOrder::class)
            ->set('no', '1001')
            ->set('phone', '01099999999')
            ->call('track')
            ->assertHasErrors('track')
            ->assertSee('لم نجد طلباً بهذا الرقم ورقم الهاتف.')
            ->assertNoRedirect();

        $this->get('/track/1001')->assertDontSee('قدر طبخ بغطاء');
    }

    public function test_guest_tracks_with_number_and_phone(): void
    {
        $order = $this->placeOrder(['TF-001' => 1], '01012345678', forget: true);
        $this->travelTo(now()->addDay());
        $this->ready($order);
        app(Transitions::class)->move($order->merchantOrders->first()->fresh(), S::Ready, S::Shipped, Transitions::MERCHANT);

        Livewire::test(TrackOrder::class)
            ->set('no', '١٠٠١')
            ->set('phone', '+20 10 1234 5678')
            ->call('track')
            ->assertRedirect('/track/1001');

        $placed = $order->created_at->display()->format('Y/m/d');
        $this->get('/track/1001')
            ->assertOk()
            ->assertSeeInOrder(['تم استلام الطلب', $placed, 'تم تأكيد الطلب', 'تم التجهيز', now()->display()->format('Y/m/d'), 'تم الشحن', now()->display()->format('Y/m/d'), 'تم التوصيل', 'لم يتم بعد'])
            // The products heading sits over the products, after the steps (D-542).
            ->assertSeeInOrder(['تم التوصيل', '<h2>المنتجات</h2>', 'قدر طبخ بغطاء'], false)
            ->assertDontSee('/account/orders/1001')
            ->assertSee('تتبع طلب آخر');
    }

    public function test_tries_are_limited(): void
    {
        RateLimiter::clear('track:127.0.0.1');
        $test = Livewire::test(TrackOrder::class)->set('no', '1001')->set('phone', '01099999999');
        for ($i = 0; $i < 10; $i++) {
            $test->call('track')->assertSee('لم نجد طلباً');
        }
        $test->call('track')->assertSee('محاولات كثيرة');
    }

    public function test_owner_tracks_directly(): void
    {
        $this->placeOrder(['TF-001' => 1], '01000000001', forget: true);
        // Signed in with Google under the email the order was placed with (docs/14-egypt.md, part 2).
        app(Customer::class)->loginWithGoogle('g-1', 'Sara@example.test', 'سارة', false);

        $this->get('/track/1001')
            ->assertOk()
            ->assertSee('تم استلام الطلب')
            ->assertSee('/account/orders/1001');
    }
}
