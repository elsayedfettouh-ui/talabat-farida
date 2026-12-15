<?php

namespace Tests\Feature;

use App\Enums\DocumentType;
use App\Enums\MerchantStatus;
use App\Livewire\Login;
use App\Livewire\Merchant\ForgotPassword;
use App\Livewire\Merchant\Password;
use App\Livewire\Merchant\Register;
use App\Livewire\Merchant\ResetPassword;
use App\Mail\StoreMessage;
use App\Models\Merchant;
use App\Models\MerchantUser;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Merchant sign-up, status, sign-in and password (docs/12-accounts.md, parts 4 and 5). */
class MerchantAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'local';
        Storage::fake('local');
        // Uploads wait on the private disk until the form is saved (docs/09-security.md, M-5).
        Storage::fake('public');
    }

    private function pdf(string $name = 'doc.pdf', int $kb = 100): UploadedFile
    {
        // Real PDF header, so the content check (not just the name) passes.
        return UploadedFile::fake()->createWithContent($name, '%PDF-1.4
'.str_repeat('0', $kb * 1024));
    }

    private function fillData($component, array $override = [])
    {
        $data = array_merge([
            'trade_name' => 'متجر الأواني', 'contact_name' => 'سارة', 'phone' => '٠١٠ ٥١٢٣ ٤٥٦٧', 'email' => 'Shop@Example.test',
            'cr_number' => '1010123456', 'iban' => 'eg38 0019 0005 0000 0000 2631 8000 2', 'city' => 'القاهرة', 'vat_number' => '',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ], $override);
        foreach ($data as $field => $value) {
            $component->set($field, $value);
        }

        return $component;
    }

    private function register(): MerchantUser
    {
        $this->fillData(Livewire::test(Register::class))
            ->call('next')->assertSet('step', 'email')
            ->set('code', '1234')->call('verify')->assertSet('step', 'files')
            // BUG-003 (docs/10-testing.md): the file labels showed their translation keys.
            ->assertSee('شهادة الآيبان')->assertSee('بطاقة الرقم القومي')->assertDontSee('validation.attributes')
            ->set('files.cr', $this->pdf())->set('files.id', $this->pdf())->set('files.iban', $this->pdf())
            // The terms of sale must be accepted, and their link opens in a new tab (docs/15-pre-launch.md, part 10.3).
            ->assertSee('href="'.route('merchant.terms').'" target="_blank"', false)
            ->call('submit')
            ->assertHasErrors(['terms' => 'accepted'])->assertSee(__('terms.required'))
            ->set('terms', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect('/merchant/status');

        return MerchantUser::where('email', 'shop@example.test')->sole();
    }

    public function test_sign_up_saves_a_pending_store_with_files(): void
    {
        $this->startSession();
        $before = session()->getId();
        $user = $this->register();

        // A new session id after sign-up, and no upload ever on the public disk (docs/09-security.md, M-4 and M-5).
        $this->assertNotSame($before, session()->getId());
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertNotEmpty(Storage::disk('local')->files('livewire-tmp'));

        $merchant = $user->merchant;
        $this->assertSame(MerchantStatus::Pending, $merchant->status);
        $this->assertSame('01051234567', $user->phone);
        $this->assertSame('EG380019000500000000263180002', $merchant->iban);
        $this->assertTrue($user->is_primary);
        $this->assertNotNull($merchant->terms_accepted_at);
        // The version of the terms of sale it agreed to (docs/15-pre-launch.md, part 13.4, D-336).
        $this->assertSame(1, $merchant->terms_version);
        $this->assertSame(3, $merchant->documents()->count());
        Storage::disk('local')->assertExists($merchant->documents()->first()->path);
        $this->assertTrue(Auth::guard('merchant')->check());

        $this->get('/merchant')->assertRedirect('/merchant/status');
        $this->get('/merchant/status')->assertOk()->assertSee(__('panel.merchant.status.pending'))->assertSee('noindex', false);
    }

    public function test_sign_up_checks_data_phone_and_files(): void
    {
        $this->fillData(Livewire::test(Register::class), ['iban' => '12', 'email' => 'x', 'password' => 'short', 'password_confirmation' => 'short'])
            ->call('next')
            ->assertHasErrors(['iban', 'email', 'password'])
            ->assertSee('رقم الآيبان غير صحيح.')
            ->assertSet('step', 'data');

        $this->fillData(Livewire::test(Register::class))
            ->call('next')->set('code', '9999')->call('verify')
            ->assertSee(__('merchant.code.errors.wrong'))->assertSet('step', 'email');

        $this->fillData(Livewire::test(Register::class), ['tax_enabled' => true, 'vat_number' => '123456789'])
            ->call('next')->set('code', '1234')->call('verify')
            ->set('files.cr', UploadedFile::fake()->image('cr.jpg'))
            ->set('files.id', $this->pdf('big.pdf', 3000))
            ->set('files.iban', $this->pdf())
            ->call('submit')
            ->assertHasErrors(['files.cr', 'files.id', 'files.vat'])
            ->assertSee('يجب أن يكون السجل التجاري بصيغة PDF.')
            ->assertSee('البطاقة الضريبية');

        $this->assertSame(0, Merchant::where('is_owner', false)->count());
    }

    public function test_used_phone_or_email_is_refused(): void
    {
        $this->register();
        Auth::guard('merchant')->logout();

        $this->fillData(Livewire::test(Register::class))
            ->call('next')
            ->assertHasErrors(['phone', 'email'])
            ->assertSee('رقم الهاتف مستخدم في حساب آخر.');
    }

    public function test_rejected_store_fixes_and_resends(): void
    {
        $user = $this->register();
        $user->merchant->forceFill(['status' => MerchantStatus::Rejected, 'rejection_reason' => 'الهوية غير واضحة'])->save();
        Auth::forgetGuards(); // Next request reads the account again, like a real one.

        $this->get('/merchant/status')->assertSee(__('panel.merchant.status.rejected'))->assertSee('الهوية غير واضحة')->assertSee('/merchant/status/edit');
        $this->get('/merchant/status/edit')->assertOk()->assertSee(__('panel.merchant.resubmit_title'));

        Livewire::test(Register::class, ['resubmit' => true])
            ->assertSet('phone', '01051234567')
            ->set('trade_name', 'متجر الأواني الحديثة')
            ->call('next')->assertSet('step', 'files')
            ->set('files.id', $this->pdf('id-new.pdf'))
            ->call('submit')->assertHasErrors(['terms' => 'accepted'])
            ->set('terms', true)
            ->call('submit')
            ->assertRedirect('/merchant/status');

        $merchant = $user->merchant->fresh();
        $this->assertSame(MerchantStatus::Pending, $merchant->status);
        $this->assertNull($merchant->rejection_reason);
        $this->assertSame('متجر الأواني الحديثة', $merchant->trade_name);
        $this->assertSame('id-new.pdf', $merchant->documents()->where('type', DocumentType::Identity)->value('original_name'));
        $this->get('/merchant/status/edit')->assertRedirect('/merchant/status');
    }

    public function test_approved_store_opens_the_panel(): void
    {
        $user = $this->register();
        $user->merchant->forceFill(['status' => MerchantStatus::Approved])->save();
        Auth::forgetGuards();

        $this->get('/merchant/status')->assertRedirect('/merchant');
        $this->get('/merchant')->assertOk()->assertSee('متجر الأواني');

        $user->merchant->forceFill(['status' => MerchantStatus::Suspended])->save();
        Auth::forgetGuards();
        $this->get('/merchant')->assertRedirect('/merchant/status');
        $this->get('/merchant/status')->assertSee('حسابك موقوف');
    }

    public function test_sign_in_with_password(): void
    {
        $user = $this->register();
        Auth::guard('merchant')->logout();

        Livewire::test(Login::class)->call('show', 'email')->set('email', 'shop@example.test')->set('password', 'wrong123')
            ->call('loginWithPassword')->assertSee('البريد الإلكتروني أو كلمة المرور غير صحيحة.');

        Livewire::test(Login::class)->set('email', 'SHOP@example.test')->set('password', 'secret123')
            ->call('loginWithPassword')->assertRedirect('/merchant');
        $this->assertSame($user->id, Auth::guard('merchant')->id());
        Auth::guard('merchant')->logout();

    }

    public function test_a_forgotten_password_is_reset_by_an_email_link(): void
    {
        $user = $this->register();
        Auth::guard('merchant')->logout();
        Notification::fake();
        $mail = Mail::fake();

        // The same answer for an email with no account (docs/14-egypt.md, part 3).
        Livewire::test(ForgotPassword::class)->set('email', 'nobody@example.test')->call('send')->assertHasNoErrors()->assertSet('sent', true);
        Livewire::test(ForgotPassword::class)->set('email', 'Shop@Example.test')->call('send')->assertHasNoErrors()->assertSet('sent', true);
        $sent = $mail->sent(StoreMessage::class);
        $this->assertCount(1, $sent);
        $this->assertSame('shop@example.test', $sent->first()->to[0]['address']);
        preg_match('#/merchant/reset-password/([^?]+)#', $sent->first()->url, $m);

        $this->get('/merchant/reset-password/'.$m[1].'?email=shop%40example.test')->assertOk();
        Livewire::test(ResetPassword::class, ['token' => 'wrong'])->set('email', 'shop@example.test')
            ->set('password', 'newpass123')->set('password_confirmation', 'newpass123')->call('save')->assertHasErrors('email');
        Livewire::test(ResetPassword::class, ['token' => $m[1]])->set('email', 'shop@example.test')
            ->set('password', 'newpass123')->set('password_confirmation', 'newpass123')->call('save')->assertRedirect('/login');
        $this->assertSame(__('panel.merchant.reset.done'), session('toast'));

        // The sign-in page opens on the merchant tab (D-245); without the reset it opens on the buyer's.
        Livewire::test(Login::class)->assertSet('tab', 'email');
        session()->forget('login.tab');
        Livewire::test(Login::class)->assertSet('tab', 'buyer');

        Livewire::test(Login::class)->call('show', 'email')->set('email', 'shop@example.test')->set('password', 'newpass123')
            ->call('loginWithPassword')->assertRedirect('/merchant');
        $this->assertSame($user->id, Auth::guard('merchant')->id());
    }

    public function test_sign_up_code_shows_only_the_newest_message(): void
    {
        // BUG-001 (docs/10-testing.md): wrong codes on one page piled up and the first one stayed.
        $page = $this->fillData(Livewire::test(Register::class))->call('next')->assertSet('step', 'email');
        for ($i = 0; $i < 5; $i++) {
            $page->set('code', '0000')->call('verify');
        }
        $this->assertSame([__('merchant.code.errors.renew')], $page->errors()->get('code'));
        $page->set('code', '1234')->call('verify')->assertSet('step', 'email');
        $this->assertCount(1, $page->errors()->get('code'));
        $this->assertStringStartsWith('محاولات كثيرة', $page->errors()->first('code'));
    }

    public function test_sixth_wrong_password_in_a_minute_waits(): void
    {
        $this->register();
        Auth::guard('merchant')->logout();

        // All tries on one page, as in the browser: only the newest message shows (BUG-001).
        $page = Livewire::test(Login::class)->call('show', 'email')->set('email', 'shop@example.test');
        for ($i = 0; $i < 5; $i++) {
            $page->set('password', 'wrong123')->call('loginWithPassword');
        }
        $page->set('password', 'secret123')->call('loginWithPassword')->assertSee('محاولات كثيرة')->assertNoRedirect();
        $this->assertCount(1, $page->errors()->get('email'));

        $this->travel(61)->seconds();
        Livewire::test(Login::class)->set('email', 'shop@example.test')->set('password', 'secret123')
            ->call('loginWithPassword')->assertRedirect('/merchant');
    }

    public function test_staff_must_change_first_password(): void
    {
        $owner = $this->register();
        $owner->merchant->forceFill(['status' => MerchantStatus::Approved])->save();
        $staff = $owner->merchant->users()->create([
            'name' => 'موظف', 'email' => 'staff@example.test', 'phone' => '01033333333', 'password' => 'first123', 'permissions' => ['orders'],
        ]);
        $staff->forceFill(['must_change_password' => true])->save();

        Auth::guard('merchant')->login($staff);
        $this->get('/merchant')->assertRedirect('/merchant/password');
        $this->get('/merchant/password')->assertOk()->assertSee(__('panel.merchant.password_forced'));

        Livewire::test(Password::class)->set('password', 'new12345')->set('password_confirmation', 'new12345')
            ->call('save')->assertRedirect('/merchant');

        $this->assertFalse($staff->fresh()->must_change_password);
        $this->get('/merchant')->assertOk();
    }

    public function test_guards_are_kept_apart(): void
    {
        // Merchants sign in on /login (docs/12-accounts.md, part 9).
        $this->get('/merchant')->assertRedirect('/login');
        $this->get('/merchant/status')->assertRedirect('/login');
        $this->get('/merchant/login')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee(__('store.login.tab_email'))->assertSee(__('panel.merchant.register_link'));
        $this->get('/merchant/register')->assertOk()->assertSee('تسجيل تاجر جديد');

        $this->register();
        $this->get('/merchant/login')->assertRedirect('/merchant');
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/account')->assertRedirect('/login');

        $this->app['env'] = 'testing';
        $this->post('/merchant/logout')->assertRedirect('/login');
        $this->assertFalse(Auth::guard('merchant')->check());
    }
}
