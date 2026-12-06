<?php

namespace Tests\Feature;

use App\Livewire\Login;
use App\Models\Admin;
use App\Models\Customer;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** One sign-in for buyers and merchants (docs/12-accounts.md, part 9, D-193 to D-199). */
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

    public function test_the_admin_cannot_sign_in_here(): void
    {
        Admin::create(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);

        Livewire::test(Login::class)->call('show', 'email')->set('email', 'boss@example.test')->set('password', 'secret123')
            ->call('loginWithPassword')->assertNoRedirect()->assertSee('الإيميل أو كلمة السر غير صحيحة.');
        $this->assertFalse(Auth::guard('admin')->check());
        $this->get('/admin/login')->assertOk();
    }
}
