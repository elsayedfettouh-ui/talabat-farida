<?php

namespace Tests\Feature;

use App\Livewire\Admin\TwoFactorChallenge;
use App\Livewire\Login;
use App\Models\Admin;
use App\Models\Customer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** One sign-in page (docs/12-accounts.md, parts 9 and 9.1, D-193 to D-206); buyers use Google (AccountTest). */
class UnifiedLoginTest extends TestCase
{
    use MakesOrders;

    public function test_the_buyer_tab_opens_first_and_offers_merchant_sign_up(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('مشترٍ')->assertSee('تاجر أو إدارة')
            ->assertSee('سجّل متجرك')->assertSee('href="'.route('merchant.register').'"', false);
        Livewire::test(Login::class)->assertSet('tab', 'buyer')->assertSet('remember', true);
    }

    public function test_email_and_password_for_merchants_back_to_the_asked_page(): void
    {
        $this->taxedMerchant();
        $this->get('/merchant/products')->assertRedirect('/login');

        Livewire::test(Login::class)->call('show', 'email')->set('email', 'pots@example.test')->set('password', 'secret123')
            ->call('loginWithPassword')->assertRedirect('/merchant/products');
        $this->assertTrue(Auth::guard('merchant')->check());
    }

    private function admin(string $email = 'boss@example.test', bool $twoFactor = true): Admin
    {
        $admin = Admin::create(['name' => 'المدير', 'email' => $email, 'password' => 'secret123']);
        if ($twoFactor) {
            $admin->forceFill(['two_factor_secret' => app(Google2FA::class)->generateSecretKey(32), 'two_factor_recovery_codes' => ['AAAA-1111'], 'two_factor_confirmed_at' => now()])->save();
        }

        return $admin;
    }

    private function password(string $email, string $password = 'secret123')
    {
        return Livewire::test(Login::class)->call('show', 'email')->set('email', $email)->set('password', $password)->call('loginWithPassword');
    }

    private function appCode(Admin $admin)
    {
        return Livewire::test(TwoFactorChallenge::class)->set('code', app(Google2FA::class)->getCurrentOtp($admin->fresh()->two_factor_secret))->call('verify');
    }

    public function test_the_admin_signs_in_here_then_gives_the_second_step(): void
    {
        $admin = $this->admin();

        Livewire::test(Login::class)->call('show', 'email')->assertSee(__('store.login.email_intro'));
        $this->password(' Boss@Example.test ')->assertRedirect('/admin/two-factor');
        $this->assertFalse(Auth::guard('admin')->check());
        $this->assertFalse(Auth::guard('merchant')->check());

        $this->appCode($admin)->assertRedirect('/admin');
        $this->assertSame($admin->id, Auth::guard('admin')->id());
    }

    public function test_an_admin_without_the_second_step_sets_it_up(): void
    {
        $this->admin(twoFactor: false);

        $this->password('boss@example.test')->assertRedirect('/admin/two-factor/setup');
        $this->get('/admin/two-factor/setup')->assertOk()->assertSee('Google Authenticator');
    }

    public function test_remember_me_does_not_apply_to_the_admin(): void
    {
        $admin = $this->admin();

        $this->password('boss@example.test')->assertSet('remember', true)->assertRedirect('/admin/two-factor');
        $this->appCode($admin)->assertRedirect('/admin');

        $this->assertFalse(Auth::guard('admin')->viaRemember());
        $remember = array_filter(Cookie::getQueuedCookies(), fn ($cookie) => str_starts_with($cookie->getName(), 'remember_'));
        $this->assertSame([], $remember);
    }

    public function test_the_admin_returns_to_the_admin_page_it_asked_for_and_only_that(): void
    {
        $admin = $this->admin();

        $this->get('/admin/orders')->assertRedirect('/login');
        $this->password('boss@example.test');
        $this->appCode($admin)->assertRedirect('/admin/orders');

        Auth::guard('admin')->logout();
        $this->get('/merchant/products')->assertRedirect('/login');
        $this->password('boss@example.test');
        $this->appCode($admin)->assertRedirect('/admin');
    }

    public function test_an_email_of_the_admin_and_a_merchant_picks_one(): void
    {
        $merchant = $this->taxedMerchant();
        $admin = $this->admin('pots@example.test');

        $page = $this->password('pots@example.test')->assertNoRedirect()
            ->assertSet('password', '')
            ->assertSee(__('store.login.choose_title'))->assertSee('لوحة الإدارة')->assertSee('لوحة التاجر: بيت القدور')
            ->assertDontSee('حسابي كمشتري');
        $page->call('choose', 'admin')->assertRedirect('/admin/two-factor');
        $this->appCode($admin)->assertRedirect('/admin');
        $this->assertFalse(Auth::guard('merchant')->check());

        Auth::guard('admin')->logout();
        $this->password('pots@example.test')->call('choose', 'merchant')->assertRedirect('/merchant');
        $this->assertSame($merchant->users()->first()->id, Auth::guard('merchant')->id());
        $this->assertFalse(Auth::guard('admin')->check());
    }

    public function test_the_password_decides_when_the_email_is_shared(): void
    {
        $this->taxedMerchant();
        $admin = $this->admin('pots@example.test');
        $admin->forceFill(['password' => 'adminpass9'])->save();

        $this->password('pots@example.test')->assertRedirect('/merchant');
        Auth::guard('merchant')->logout();
        $this->password('pots@example.test', 'adminpass9')->assertRedirect('/admin/two-factor');
    }

    public function test_the_admin_or_merchant_choice_lasts_five_minutes_and_works_once(): void
    {
        $this->taxedMerchant();
        $this->admin('pots@example.test');

        $page = $this->password('pots@example.test');
        $this->travel(Login::CHOICE_SECONDS + 1)->seconds();
        $page->call('choose', 'admin')->assertNoRedirect()->assertSet('choosing', '')
            ->assertSee(__('store.login.errors.choice_expired_email'));
        $this->assertNull(session('admin.pending'));

        $this->travelBack();
        $page = $this->password('pots@example.test');
        session()->forget('login.choice'); // as if the choice was already used in another tab
        $page->call('choose', 'merchant')->assertNoRedirect();
        $this->assertFalse(Auth::guard('merchant')->check());
    }

    public function test_one_count_of_wrong_passwords_for_the_admin_and_the_merchant(): void
    {
        $this->taxedMerchant();
        $admin = $this->admin('pots@example.test');
        $admin->forceFill(['password' => 'adminpass9'])->save();

        for ($i = 0; $i < 5; $i++) {
            $this->password('pots@example.test', 'wrong123')->assertSee('البريد الإلكتروني أو كلمة المرور غير صحيحة.');
        }
        foreach (['secret123', 'adminpass9'] as $right) {
            $this->password('pots@example.test', $right)->assertNoRedirect()->assertSee('محاولات كثيرة');
        }
        $this->assertFalse(Auth::guard('merchant')->check());
        $this->assertNull(session('admin.pending'));
    }

    public function test_admin_pages_lead_to_this_page(): void
    {
        $admin = $this->admin();

        $this->get('/admin/login')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/two-factor')->assertRedirect('/login');
        $this->get('/admin/two-factor/setup')->assertRedirect('/login');

        Auth::guard('admin')->login($admin);
        session()->put('admin.seen', now()->getTimestamp());
        $this->post('/admin/logout')->assertRedirect('/login');

        Auth::guard('admin')->login($admin);
        session()->put('admin.seen', now()->getTimestamp());
        $this->travel(2)->hours();
        $this->travel(1)->minutes();
        $this->get('/admin')->assertRedirect('/login');
        $this->followRedirects($this->get('/admin/orders'))->assertSee('تاجر أو إدارة');
    }
}
