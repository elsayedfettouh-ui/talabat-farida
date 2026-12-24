<?php

namespace Tests\Feature;

use App\Account\Customer;
use App\Cart\Cart;
use App\Livewire\Checkout;
use App\Livewire\Login;
use App\Models\Customer as CustomerModel;
use App\Models\Order;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as GoogleUser;
use Livewire\Livewire;
use Mockery;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/**
 * Buyer sign-in with Google, the account and order pages (docs/14-egypt.md, part 2,
 * docs/05-storefront.md, parts 4 and 7, docs/06-orders.md, part 8). Google is faked.
 */
class AccountTest extends TestCase
{
    use MakesOrders;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google' => ['client_id' => 'test-id', 'client_secret' => 'test-secret', 'redirect' => 'http://localhost/auth/google/callback']]);
    }

    /** Google answers with this account on the callback. */
    private function google(string $email = 'sara@example.test', string $id = 'g-1', bool $verified = true): void
    {
        $user = (new GoogleUser)->setRaw(['email_verified' => $verified])->map(['id' => $id, 'email' => $email, 'name' => 'سارة أحمد']);
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->andReturn($user);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    private function signIn(string $email = 'sara@example.test', string $id = 'g-1')
    {
        $this->google($email, $id);

        return $this->get('/auth/google/callback');
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get('/account')->assertRedirect('/login');
        $this->get('/account/orders/1000')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('تسجيل الدخول')->assertSee('الدخول بحساب Google')->assertSee('noindex', false);
    }

    public function test_without_google_keys_the_button_is_hidden_and_the_routes_go_back(): void
    {
        config(['services.google.client_id' => null]);
        $this->get('/login')->assertOk()->assertDontSee('class="btn google"', false)->assertSee(__('store.login.google_off'));
        $this->get('/auth/google')->assertRedirect('/login');
        $this->get('/auth/google/callback')->assertRedirect('/login')->assertSessionHas('google_error');
    }

    public function test_the_button_goes_to_google_and_keeps_remember_me(): void
    {
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('redirect')->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/auth/google?remember=1')->assertRedirect('https://accounts.google.com/o/oauth2/auth')->assertSessionHas('google.remember', true);
    }

    public function test_a_new_google_account_becomes_a_buyer_and_the_same_one_signs_in_again(): void
    {
        $this->signIn()->assertRedirect('/account');
        $customer = CustomerModel::query()->sole();
        $this->assertSame(['sara@example.test', 'g-1', 'سارة أحمد'], [$customer->email, $customer->google_id, $customer->name]);
        $this->assertTrue(app(Customer::class)->check());

        app(Customer::class)->logout();
        $this->signIn('Sara@Example.test')->assertRedirect('/account');
        $this->assertSame(1, CustomerModel::query()->count());
    }

    public function test_an_unconfirmed_google_email_is_refused(): void
    {
        $this->google(verified: false);
        $this->get('/auth/google/callback')->assertRedirect('/login')->assertSessionHas('google_error', __('store.login.errors.google_email'));
        $this->assertSame(0, CustomerModel::query()->count());
    }

    public function test_sign_in_shows_orders_placed_with_the_same_email(): void
    {
        // Placed as a guest before the account existed (docs/14-egypt.md, part 2).
        $this->placeOrder(['TF-003' => 1, 'TF-006' => 2], email: 'Sara@Example.test', forget: true);

        $this->signIn()->assertRedirect('/account');

        $this->get('/account')
            ->assertOk()
            ->assertSee('sara@example.test')
            ->assertSee('عدد الطلبات: 1')
            ->assertSee('1001');

        $this->get('/account/orders/1001')
            ->assertOk()
            ->assertSee('غلاية كهربائية')
            ->assertSee('الدفع عند الاستلام')
            ->assertSee('/orders/1001/print');
    }

    public function test_other_peoples_orders_are_not_shown(): void
    {
        $this->placeOrder(['TF-006' => 1], email: 'other@example.test', forget: true);
        $this->placeOrder(['TF-006' => 1], email: 'sara@example.test', forget: true);

        $this->signIn();
        $this->get('/account/orders/1001')->assertNotFound();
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
        $this->post('/logout')->assertRedirect('/');
        $this->assertFalse(app(Customer::class)->check());
        $this->get('/account')->assertRedirect('/login');
    }

    public function test_a_signed_in_buyer_orders_with_the_google_email(): void
    {
        $this->signIn();
        app(Cart::class)->set('TF-006', 1);

        Livewire::test(Checkout::class)
            ->assertDontSee('id="c-email"', false)
            ->set('name', 'عميل')->set('phone', '01012345678')->set('city', 'الجيزة')->set('area', 'الدقي')->set('address', 'شارع 1، عمارة 2')
            ->call('next')->call('next')->set('terms', true)->call('confirm')
            ->assertRedirect('/checkout/done');

        $this->get('/checkout/done')->assertSee('1001')->assertSee('/account/orders/1001')->assertSee(__('store.done.confirm'));
        $this->get('/account')->assertSee('عدد الطلبات: 1');
        $this->assertSame('sara@example.test', Order::query()->sole()->email);
    }

    public function test_the_login_page_opens_the_email_tab_for_merchant_pages(): void
    {
        $this->get('/merchant/products')->assertRedirect('/login');
        Livewire::test(Login::class)->assertSet('tab', 'email');
    }

    public function test_a_signed_in_buyer_still_reaches_the_merchant_and_admin_sign_in(): void
    {
        $this->signIn();
        $this->get('/login')->assertRedirect('/account');

        // After a new password from the emailed link.
        $this->withSession(['login.tab' => 'email'])->get('/login')->assertOk();
        session()->forget('login.tab');

        foreach (['/merchant/products', '/admin/orders'] as $page) {
            session()->forget('url.intended');
            $this->get($page)->assertRedirect();
            $this->get('/login')->assertOk()->assertSee(__('store.login.tab_email'));
            Livewire::test(Login::class)->assertSet('tab', 'email');
        }
    }
}
