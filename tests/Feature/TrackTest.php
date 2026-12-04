<?php

namespace Tests\Feature;

use App\Account\Customer;
use App\Catalog\Catalog;
use App\Livewire\TrackOrder;
use App\Orders\OrderStore;
use Livewire\Livewire;
use Tests\TestCase;

/** Order tracking (D-014, docs/05-storefront.md part 4). */
class TrackTest extends TestCase
{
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
            ->assertSee('اكتب رقم الطلب بالأرقام.');
    }

    public function test_wrong_pair_gets_one_message(): void
    {
        $this->app['env'] = 'local';
        Livewire::test(TrackOrder::class)
            ->set('no', '1000')
            ->set('phone', '0599999999')
            ->call('track')
            ->assertHasErrors('track')
            ->assertSee('ما لقينا طلب بهذا الرقم والجوال.')
            ->assertNoRedirect();

        $this->get('/track/1000')->assertDontSee('تم الشحن');
    }

    public function test_demo_order_can_be_tracked_on_local(): void
    {
        $this->app['env'] = 'local';
        Livewire::test(TrackOrder::class)
            ->set('no', '١٠٠٠')
            ->set('phone', '051 234 5678')
            ->call('track')
            ->assertRedirect('/track/1000');

        $this->get('/track/1000')
            ->assertOk()
            ->assertSeeInOrder(['تم استلام الطلب', '2026/11/28', 'تم الشحن', '2026/11/30', 'تم التوصيل', 'لم يتم بعد'])
            ->assertDontSee('/account/orders/1000')
            ->assertSee('تتبع طلب ثاني');
    }

    public function test_demo_order_is_not_there_outside_local(): void
    {
        Livewire::test(TrackOrder::class)
            ->set('no', '1000')
            ->set('phone', '0512345678')
            ->call('track')
            ->assertHasErrors('track');
    }

    public function test_owner_tracks_directly(): void
    {
        $this->app['env'] = 'local';
        app(OrderStore::class)->addDemoOrders(app(Catalog::class), '0500000001');
        app(Customer::class)->login('0500000001');

        $this->get('/track/999')
            ->assertOk()
            ->assertSee('تم التوصيل')
            ->assertSee('2026/11/16')
            ->assertSee('/account/orders/999');
    }
}
