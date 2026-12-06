<?php

namespace Tests\Feature;

use App\Account\Customer;
use App\Cart\Cart;
use App\Livewire\Checkout;
use App\Livewire\Login;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** Sign-in, account and order pages (docs/05-storefront.md, parts 4 and 7, docs/06-orders.md, part 8). */
class AccountTest extends TestCase
{
    use MakesOrders;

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
            ->assertSee('storage/logs/laravel.log')
            ->call('resend')
            ->assertNotDispatched('toast')
            ->set('code', '12')
            ->call('verify')
            ->assertSee('الرمز 4 أرقام.')
            ->call('changeNumber')
            ->assertSet('sentTo', '');

        $this->assertFalse(app(Customer::class)->check());
    }

    public function test_repeated_wrong_codes_show_the_newest_message(): void
    {
        // BUG-001 (docs/10-testing.md): the same page kept showing the first "wrong code".
        $this->asLocal();
        $page = Livewire::test(Login::class)->set('phone', '0512345678')->call('send');
        $shown = function () use ($page): array {
            $errors = $page->errors()->get('code');
            $this->assertCount(1, $errors);

            return $errors;
        };

        for ($i = 1; $i <= 4; $i++) {
            $page->set('code', '0000')->call('verify');
            $this->assertSame([__('store.login.errors.wrong')], $shown());
        }
        $page->set('code', '0000')->call('verify');
        $this->assertSame([__('store.login.errors.renew')], $shown());

        // The sixth try within the minute waits (D-091), even with the right code.
        $page->set('code', '1234')->call('verify')->assertSee('حاولت كثير، انتظر');
        $this->assertStringStartsWith('حاولت كثير', $shown()[0]);
        $this->assertFalse(app(Customer::class)->check());
    }

    public function test_sign_in_shows_orders_placed_with_the_same_phone(): void
    {
        // Placed as a guest before the account existed (D-135).
        $this->placeOrder(['TF-003' => 1, 'TF-006' => 2], '0512345678', forget: true);

        $this->signIn()->assertRedirect('/account');

        $this->assertSame('0512345678', app(Customer::class)->phone());
        $this->get('/account')
            ->assertOk()
            ->assertSee('0512345678')
            ->assertSee('عدد الطلبات: 1')
            ->assertSeeInOrder(['1001', 'تم استلام الطلب', '187.00']);

        $this->get('/account/orders/1001')
            ->assertOk()
            ->assertSee('غلاية كهربائية')
            ->assertSee('الدفع عند الاستلام')
            ->assertSee('187.00')
            ->assertSee('/orders/1001/print');
    }

    public function test_other_peoples_orders_are_not_shown(): void
    {
        $this->placeOrder(['TF-006' => 1], '0500000002', forget: true);
        $this->placeOrder(['TF-006' => 1], '0500000001', forget: true);

        $this->signIn('0500000001');
        $this->get('/account/orders/1001')->assertNotFound()->assertSee('ما لقينا هذا الطلب');
        $this->get('/account/orders/1002')->assertOk();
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
        $this->get('/account')->assertSee('عدد الطلبات: 1');
    }
}
