<?php

namespace Tests\Feature;

use App\Livewire\Admin\TwoFactorChallenge;
use App\Livewire\Admin\TwoFactorSetup;
use App\Livewire\Login;
use App\Models\Admin;
use App\Models\Customer;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** Super admin account, sign-in on /login and second step (docs/12-accounts.md, parts 6 and 9.1). */
class AdminAuthTest extends TestCase
{
    private function admin(): Admin
    {
        return Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
    }

    private function passwordStep(): void
    {
        Livewire::test(Login::class)->call('show', 'email')->set('email', 'boss@example.test')->set('password', 'secret123')->call('loginWithPassword');
    }

    public function test_repeated_wrong_passwords_on_one_page_show_the_wait(): void
    {
        // BUG-001 (docs/10-testing.md): the same page kept showing the first message.
        $this->admin();
        $page = Livewire::test(Login::class)->call('show', 'email')->set('email', 'boss@example.test');
        for ($i = 0; $i < 5; $i++) {
            $page->set('password', 'wrong123')->call('loginWithPassword');
            $this->assertSame([__('panel.wrong_login')], $page->errors()->get('email'));
        }

        $page->set('password', 'secret123')->call('loginWithPassword')->assertNoRedirect();
        $this->assertCount(1, $page->errors()->get('email'));
        $this->assertStringStartsWith('محاولات كثيرة', $page->errors()->first('email'));
    }

    public function test_create_command(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('الاسم', 'المدير')
            ->expectsQuestion('البريد الإلكتروني', 'Boss@Example.test')
            ->expectsQuestion('كلمة المرور', 'secret123')
            ->expectsQuestion('تأكيد كلمة المرور', 'secret123')
            ->assertSuccessful();

        $this->assertTrue(Admin::where('email', 'boss@example.test')->exists());

        $this->artisan('admin:create')
            ->expectsQuestion('الاسم', 'ثاني')
            ->expectsQuestion('البريد الإلكتروني', 'two@example.test')
            ->expectsQuestion('كلمة المرور', 'short')
            ->expectsQuestion('تأكيد كلمة المرور', 'short')
            ->assertFailed();
        $this->assertSame(1, Admin::count());
    }

    public function test_first_sign_in_sets_up_the_second_step(): void
    {
        $admin = $this->admin();

        Livewire::test(Login::class)->call('show', 'email')->set('email', 'boss@example.test')->set('password', 'wrong123')
            ->call('loginWithPassword')->assertSee('البريد الإلكتروني أو كلمة المرور غير صحيحة.');
        $this->passwordStep();
        $this->assertFalse(Auth::guard('admin')->check());

        $this->get('/admin/two-factor')->assertRedirect('/admin/two-factor/setup');
        $this->get('/admin/two-factor/setup')->assertOk()->assertSee('<svg', false)->assertSee('Google Authenticator');
        $secret = session('admin.setup_secret');

        Livewire::test(TwoFactorSetup::class)->set('code', '000000')->call('confirm')->assertSee('الرمز غير صحيح.');
        $component = Livewire::test(TwoFactorSetup::class)
            ->set('code', app(Google2FA::class)->getCurrentOtp($secret))->call('confirm')
            ->assertSee('الرموز الاحتياطية');

        $this->assertCount(8, $component->get('recovery'));
        $this->assertTrue(Auth::guard('admin')->check());
        $this->assertTrue($admin->fresh()->hasTwoFactor());
        $this->get('/admin')->assertOk()->assertSee('المدير');
    }

    public function test_later_sign_in_takes_app_code_or_one_recovery_code(): void
    {
        $admin = $this->admin();
        $secret = app(Google2FA::class)->generateSecretKey(32);
        $admin->forceFill(['two_factor_secret' => $secret, 'two_factor_recovery_codes' => ['AAAA-1111', 'BBBB-2222'], 'two_factor_confirmed_at' => now()])->save();

        $this->get('/admin')->assertRedirect('/login');
        $this->passwordStep();
        $this->get('/admin/two-factor')->assertOk();
        Livewire::test(TwoFactorChallenge::class)->set('code', app(Google2FA::class)->getCurrentOtp($secret))
            ->call('verify')->assertRedirect('/admin');
        Auth::guard('admin')->logout();

        $this->passwordStep();
        Livewire::test(TwoFactorChallenge::class)->set('code', 'aaaa1111')->call('verify')->assertRedirect('/admin');
        $this->assertSame(['BBBB-2222'], $admin->fresh()->two_factor_recovery_codes);
        Auth::guard('admin')->logout();

        $this->passwordStep();
        Livewire::test(TwoFactorChallenge::class)->set('code', 'AAAA-1111')->call('verify')->assertSee('الرمز غير صحيح.');
        $this->assertFalse(Auth::guard('admin')->check());
    }

    public function test_reset_command_turns_the_second_step_off(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['two_factor_secret' => 'X', 'two_factor_recovery_codes' => ['AAAA-1111'], 'two_factor_confirmed_at' => now()])->save();

        $this->artisan('admin:reset-2fa', ['email' => 'boss@example.test'])->assertSuccessful();
        $this->assertFalse($admin->fresh()->hasTwoFactor());
        $this->artisan('admin:reset-2fa', ['email' => 'none@example.test'])->assertFailed();
    }

    public function test_session_ends_after_two_idle_hours(): void
    {
        $admin = $this->admin();
        Auth::guard('admin')->login($admin);
        session()->put('admin.seen', time());

        $this->get('/admin')->assertOk();
        $this->travel(2)->hours();
        $this->travel(1)->minutes();
        $this->get('/admin')->assertRedirect('/login');
        $this->assertFalse(Auth::guard('admin')->check());
    }

    public function test_merchant_or_customer_cannot_open_admin(): void
    {
        $this->get('/admin/login')->assertRedirect('/login');
        $this->get('/admin/two-factor')->assertRedirect('/login');

        $customer = Customer::create(['phone' => '01012345678']);
        Auth::guard('customer')->login($customer);
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/merchant')->assertRedirect('/login');
    }
}
