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

/** One sign-in for everyone (docs/12-accounts.md, parts 9 and 9.1, D-193 to D-206). */
class UnifiedLoginTest extends TestCase
{
    use MakesOrders;

    private const MERCHANT_PHONE = '0533333333';

    /** Phone and code on /login; the code in the tests is always "1234". */
    private function codeFor(string $phone)
    {
        $this->app['env'] = 'local'; // codes go to the log on local (D-080)

        return Livewire::test(Login::class)->set('phone', $phone)->call('send')->set('code', '1234')->call('verify');
    }

    public function test_the_phone_tab_opens_first_and_offers_merchant_sign_up(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('الجوال والرمز')->assertSee('الإيميل وكلمة السر')
            ->assertSee('سجل متجرك')->assertSee('href="'.route('merchant.register').'"', false);
        Livewire::test(Login::class)->assertSet('tab', 'phone')->assertSet('remember', true);
    }

    public function test_a_new_number_becomes_a_buyer(): void
    {
        $this->codeFor('0512345678')->assertRedirect('/account');

        $this->assertTrue(Auth::guard('customer')->check());
        $this->assertFalse(Auth::guard('merchant')->check());
        $this->assertTrue(Customer::query()->where('phone', '0512345678')->exists());
    }

    public function test_a_merchant_number_goes_to_the_panel(): void
    {
        $merchant = $this->taxedMerchant();

        $this->codeFor(self::MERCHANT_PHONE)->assertRedirect('/merchant');

        $this->assertSame($merchant->users()->first()->id, Auth::guard('merchant')->id());
        $this->assertFalse(Auth::guard('customer')->check());
        $this->assertFalse(Customer::query()->where('phone', self::MERCHANT_PHONE)->exists());
    }

    public function test_a_number_that_is_both_picks_the_merchant_panel(): void
    {
        $this->taxedMerchant();
        Customer::query()->forceCreate(['phone' => self::MERCHANT_PHONE]);

        $page = $this->codeFor(self::MERCHANT_PHONE)->assertNoRedirect()
            ->assertSet('choosing', 'بيت القدور')->assertSee('تدخل كـ؟')
            ->assertSee('لوحة التاجر: بيت القدور')->assertSee('حسابي كمشتري');
        $this->assertFalse(Auth::guard('merchant')->check());
        $this->assertFalse(Auth::guard('customer')->check());

        $page->call('choose', 'merchant')->assertRedirect('/merchant');
        $this->assertTrue(Auth::guard('merchant')->check());
        $this->assertFalse(Auth::guard('customer')->check());
    }

    public function test_a_number_that_is_both_picks_the_buyer_account(): void
    {
        $this->taxedMerchant();
        Customer::query()->forceCreate(['phone' => self::MERCHANT_PHONE]);

        $this->codeFor(self::MERCHANT_PHONE)->call('choose', 'buyer')->assertRedirect('/account');

        $this->assertTrue(Auth::guard('customer')->check());
        $this->assertFalse(Auth::guard('merchant')->check());
    }

    public function test_the_choice_runs_out_after_five_minutes(): void
    {
        $this->taxedMerchant();
        Customer::query()->forceCreate(['phone' => self::MERCHANT_PHONE]);

        $page = $this->codeFor(self::MERCHANT_PHONE)->assertSet('choosing', 'بيت القدور');
        $this->travel(Login::CHOICE_SECONDS + 1)->seconds();

        $page->call('choose', 'merchant')->assertNoRedirect()
            ->assertSet('choosing', '')->assertSet('sentTo', '')->assertSee('انتهى وقت الاختيار. اطلب رمز جديد.');
        $this->assertFalse(Auth::guard('merchant')->check());
        $this->assertFalse(Auth::guard('customer')->check());
    }

    public function test_the_choice_works_once(): void
    {
        $this->taxedMerchant();
        Customer::query()->forceCreate(['phone' => self::MERCHANT_PHONE]);

        $page = $this->codeFor(self::MERCHANT_PHONE);
        session()->forget('login.choice'); // as if it was already used

        $page->call('choose', 'merchant')->assertNoRedirect()->assertSee('انتهى وقت الاختيار');
        $this->assertFalse(Auth::guard('merchant')->check());
    }

    public function test_a_merchant_page_asked_for_skips_the_choice(): void
    {
        $this->taxedMerchant();
        Customer::query()->forceCreate(['phone' => self::MERCHANT_PHONE]);
        $this->get('/merchant/orders')->assertRedirect('/login');

        $this->codeFor(self::MERCHANT_PHONE)->assertRedirect('/merchant/orders');
        $this->assertTrue(Auth::guard('merchant')->check());
    }

    public function test_a_page_of_the_other_type_is_not_used(): void
    {
        $this->taxedMerchant();
        // A store page asked for, then the number signs in as a merchant: the panel, not the store page.
        $this->get('/account')->assertRedirect('/login');
        $this->codeFor(self::MERCHANT_PHONE)->assertRedirect('/merchant');
        Auth::guard('merchant')->logout();

        // A merchant page asked for, then a buyer signs in: "my account", not the merchant page.
        $this->get('/merchant/orders')->assertRedirect('/login');
        $this->codeFor('0512345678')->assertRedirect('/account');
    }

    public function test_email_and_password_for_merchants_back_to_the_asked_page(): void
    {
        $this->taxedMerchant();
        $this->get('/merchant/products')->assertRedirect('/login');

        Livewire::test(Login::class)->call('show', 'email')->set('email', 'pots@example.test')->set('password', 'secret123')
            ->call('loginWithPassword')->assertRedirect('/merchant/products');
        $this->assertTrue(Auth::guard('merchant')->check());
    }

    public function test_staff_phone_goes_to_the_panel(): void
    {
        $merchant = $this->taxedMerchant();
        $staff = $merchant->users()->create(['name' => 'فهد', 'email' => 'staff@example.test', 'phone' => '0559999999', 'password' => 'secret123', 'permissions' => ['products']]);

        $this->codeFor('0559999999')->assertRedirect('/merchant');
        $this->assertSame($staff->id, Auth::guard('merchant')->id());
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

        Livewire::test(Login::class)->call('show', 'email')->assertSee('للحسابات اللي لها كلمة سر.')->assertDontSee('للتجار وموظفيهم.');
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
            ->assertSet('choosingBy', 'email')->assertSet('password', '')
            ->assertSee('تدخل كـ؟')->assertSee('لوحة الإدارة')->assertSee('لوحة التاجر: بيت القدور')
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
            ->assertSee('انتهى وقت الاختيار. اكتب كلمة السر من جديد.');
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
            $this->password('pots@example.test', 'wrong123')->assertSee('الإيميل أو كلمة السر غير صحيحة.');
        }
        foreach (['secret123', 'adminpass9'] as $right) {
            $this->password('pots@example.test', $right)->assertNoRedirect()->assertSee('حاولت كثير');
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
        $this->followRedirects($this->get('/admin/orders'))->assertSee('الجوال والرمز');
    }
}
