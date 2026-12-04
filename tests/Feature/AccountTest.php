<?php

namespace Tests\Feature;

use App\Account\Customer;
use App\Cart\Cart;
use App\Livewire\Checkout;
use App\Livewire\Login;
use App\Orders\OrderStore;
use Livewire\Livewire;
use Tests\TestCase;

/** Mock sign-in, account and order pages (docs/05-storefront.md, parts 4 and 7). */
class AccountTest extends TestCase
{
    private function asLocal(): void
    {
        $this->app['env'] = 'local';
    }

    private function signIn(string $phone = '0512345678')
    {
        $this->asLocal();

        return Livewire::test(Login::class)->set('phone', $phone)->call('send')->set('code', '1234')->call('verify');
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get('/account')->assertRedirect('/login');
        $this->get('/account/orders/1000')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('تسجيل الدخول')->assertSee('noindex', false);
    }

    public function test_phone_is_checked(): void
    {
        $this->asLocal();
        Livewire::test(Login::class)
            ->set('phone', '12ab')
            ->call('send')
            ->assertHasErrors('phone')
            ->assertSee('اكتب رقم جوال صحيح بالأرقام فقط.')
            ->assertSet('sentTo', '');
    }

    public function test_sign_in_is_refused_outside_local(): void
    {
        Livewire::test(Login::class)
            ->set('phone', '0512345678')
            ->call('send')
            ->assertSee('تسجيل الدخول غير متاح حالياً.')
            ->assertSet('sentTo', '');
    }

    public function test_code_must_be_four_digits_and_resend_waits(): void
    {
        $this->asLocal();
        Livewire::test(Login::class)
            ->set('phone', '٠٥١ ٢٣٤-٥٦٧٨')
            ->call('send')
            ->assertSet('sentTo', '0512345678')
            ->assertSee('في المعاينة اكتب أي 4 أرقام.')
            ->call('resend')
            ->assertNotDispatched('toast')
            ->set('code', '12')
            ->call('verify')
            ->assertSee('الرمز 4 أرقام.')
            ->call('changeNumber')
            ->assertSet('sentTo', '');

        $this->assertFalse(app(Customer::class)->check());
    }

    public function test_sign_in_shows_account_with_demo_orders(): void
    {
        $this->signIn()->assertRedirect('/account');

        $this->assertSame('0512345678', app(Customer::class)->phone());
        $this->get('/account')
            ->assertOk()
            ->assertSee('0512345678')
            ->assertSee('عدد الطلبات: 2')
            ->assertSeeInOrder(['1000', 'تم الشحن', '187.00', '999', 'تم التوصيل', '254.00']);

        $this->get('/account/orders/1000')
            ->assertOk()
            ->assertSee('غلاية كهربائية')
            ->assertSee('بطاقة بنكية')
            ->assertSee('187.00')
            ->assertSee('/track/1000');
    }

    public function test_other_peoples_orders_are_not_shown(): void
    {
        // Order 1001 placed by someone else with another phone.
        $cart = app(Cart::class);
        $cart->set('TF-006', 1);
        app(OrderStore::class)->place($cart->review(app(\App\Catalog\Catalog::class)), [
            'name' => 'آخر', 'phone' => '0500000002', 'city' => 'جدة', 'area' => 'الحي', 'address' => 'شارع 1', 'note' => '',
        ], 'cod');

        $this->signIn('0500000001');
        $this->get('/account/orders/1001')->assertNotFound()->assertSee('ما لقينا هذا الطلب');
        $this->get('/account/orders/1000')->assertOk();
        $this->get('/account/orders/5555')->assertNotFound();
    }

    public function test_sign_in_returns_to_the_page_asked_for(): void
    {
        $this->get('/account/orders/999')->assertRedirect('/login');
        $this->signIn()->assertRedirect('/account/orders/999');
    }

    public function test_logout(): void
    {
        $this->signIn();
        $this->app['env'] = 'testing'; // CSRF checks are skipped only in the testing environment.
        $this->post('/logout')->assertRedirect('/');
        $this->assertFalse(app(Customer::class)->check());
        $this->get('/account')->assertRedirect('/login');
    }

    public function test_new_order_number_follows_demo_orders_and_owner_sees_view_link(): void
    {
        $this->signIn();
        app(Cart::class)->set('TF-006', 1);

        Livewire::test(Checkout::class)
            ->set('name', 'عميل')->set('phone', '0512345678')->set('city', 'جدة')->set('area', 'الحي')->set('address', 'شارع 1، مبنى 2')
            ->call('next')->call('next')->call('confirm')
            ->assertRedirect('/checkout/done');

        $this->get('/checkout/done')->assertSee('1001')->assertSee('عرض الطلب')->assertSee('/account/orders/1001');
        $this->get('/account')->assertSee('عدد الطلبات: 3');
    }
}
