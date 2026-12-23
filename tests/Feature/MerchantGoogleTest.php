<?php

namespace Tests\Feature;

use App\Account\MerchantGoogle;
use App\Enums\MerchantStatus;
use App\Livewire\Login;
use App\Livewire\Merchant\Account;
use App\Livewire\Merchant\Register;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\MerchantUser;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Contracts\Factory;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as GoogleUser;
use Livewire\Livewire;
use Mockery;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** Merchant and staff sign-up and sign-in with Google (docs/15-pre-launch.md, part 43, D-501 to D-503). Google is faked. */
class MerchantGoogleTest extends TestCase
{
    use MakesOrders;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google' => ['client_id' => 'test-id', 'client_secret' => 'test-secret', 'redirect' => 'http://localhost/auth/google/callback']]);
        Storage::fake('local');
        Storage::fake('public');
    }

    /** Presses the merchant button, and Google answers with this account. */
    private function google(string $email, string $id = 'g-9', bool $verified = true, string $as = 'merchant')
    {
        $user = (new GoogleUser)->setRaw(['email_verified' => $verified])->map(['id' => $id, 'email' => $email, 'name' => 'سارة أحمد']);
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('redirect')->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));
        $provider->shouldReceive('user')->andReturn($user);
        // A fresh fake each time, so the latest account answers.
        $factory = Mockery::mock(Factory::class);
        $factory->shouldReceive('driver')->with('google')->andReturn($provider);
        Socialite::swap($factory);

        $this->get('/auth/google?as='.$as)->assertRedirect('https://accounts.google.com/o/oauth2/auth');

        return $this->get('/auth/google/callback');
    }

    private function merchantUser(): MerchantUser
    {
        $this->taxedMerchant();

        return MerchantUser::query()->where('email', 'pots@example.test')->sole();
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('doc.pdf', "%PDF-1.4\n".str_repeat('0', 1024));
    }

    private function form()
    {
        return Livewire::test(Register::class)
            ->set('trade_name', 'متجر الأواني')->set('phone', '01051234567')->set('cr_number', '1010123456')
            ->set('iban', 'EG380019000500000000263180002')->set('city', 'القاهرة');
    }

    public function test_the_button_shows_for_merchants_on_sign_in_and_sign_up(): void
    {
        Livewire::test(Login::class)->call('show', 'email')
            ->assertSee(__('store.login.google_merchant'))->assertSee('name="as" value="merchant"', false);
        $this->get('/merchant/register')->assertOk()->assertSee(__('panel.merchant.google'))->assertSee('name="as" value="merchant"', false);

        config(['services.google.client_id' => null]);
        Livewire::test(Login::class)->call('show', 'email')->assertDontSee(__('store.login.google_merchant'));
        $this->get('/merchant/register')->assertOk()->assertDontSee(__('panel.merchant.google'));
        $this->get('/auth/google?as=merchant')->assertRedirect('/login')->assertSessionHas('login.tab', 'email');
    }

    public function test_a_merchant_with_the_same_email_is_linked_then_known_by_the_google_id(): void
    {
        $user = $this->merchantUser();
        $this->get('/merchant/products')->assertRedirect('/login');
        $this->google('Pots@Example.test')->assertRedirect('/merchant/products');
        $this->assertSame($user->id, Auth::guard('merchant')->id());
        $this->assertSame('g-9', $user->fresh()->google_id);
        $this->assertFalse(Auth::guard('customer')->check());
        $this->assertSame(0, Customer::query()->count());
        $this->get('/auth/google?as=merchant')->assertRedirect('/merchant');

        // The Google account's email changed; its id still finds the merchant, whose email stays.
        Auth::guard('merchant')->logout();
        $this->google('other@example.test')->assertRedirect('/merchant');
        $this->assertSame([$user->id, 'pots@example.test'], [Auth::guard('merchant')->id(), $user->fresh()->email]);
    }

    public function test_the_password_still_works_after_linking(): void
    {
        $this->merchantUser();
        $this->google('pots@example.test');
        Auth::guard('merchant')->logout();

        Livewire::test(Login::class)->call('show', 'email')->set('email', 'pots@example.test')->set('password', 'secret123')
            ->call('loginWithPassword')->assertRedirect('/merchant');
    }

    public function test_refused_google_accounts(): void
    {
        $user = $this->merchantUser();
        $error = __('store.login.errors.google_merchant');

        // An unconfirmed email never links.
        $this->google('pots@example.test', verified: false)->assertRedirect('/login')
            ->assertSessionHas('google_error', __('store.login.errors.google_email'))->assertSessionHas('login.tab', 'email');
        $this->assertNull($user->fresh()->google_id);
        $this->get('/login')->assertOk()->assertSee(__('store.login.errors.google_email'));

        // Another Google account with the same email (an address given to someone else).
        $user->forceFill(['google_id' => 'g-1'])->save();
        $this->google('pots@example.test', 'g-2')->assertRedirect('/login')->assertSessionHas('google_error', $error);
        $this->assertSame('g-1', $user->fresh()->google_id);

        // A deleted account, by its id and by its email.
        $user->delete();
        $this->google('pots@example.test', 'g-1')->assertRedirect('/login')->assertSessionHas('google_error', $error);
        $user->forceFill(['google_id' => null])->save();
        $this->google('pots@example.test', 'g-1')->assertRedirect('/login')->assertSessionHas('google_error', $error);
        $this->assertFalse(Auth::guard('merchant')->check());
    }

    public function test_staff_sign_in_with_the_email_the_merchant_added(): void
    {
        $owner = $this->merchantUser();
        $staff = new MerchantUser(['name' => 'منى', 'email' => 'mona@example.test', 'phone' => '01055555555', 'password' => 'first1234', 'permissions' => ['orders']]);
        $staff->merchant()->associate($owner->merchant_id);
        $staff->forceFill(['is_primary' => false, 'must_change_password' => true])->save();

        $this->google('mona@example.test')->assertRedirect('/merchant');
        $this->assertSame($staff->id, Auth::guard('merchant')->id());
        // The first password, which the merchant knows, is still changed first (D-089).
        $this->get('/merchant')->assertRedirect('/merchant/password');
        $staff->forceFill(['must_change_password' => false])->save();
        Auth::guard('merchant')->setUser($staff->fresh());
        $this->get('/merchant/orders')->assertOk();
        $this->get('/merchant/products')->assertForbidden();
    }

    public function test_the_same_email_goes_where_the_button_was_pressed_and_never_to_the_admin(): void
    {
        $this->merchantUser();
        Admin::createPrimary(['name' => 'المدير', 'email' => 'pots@example.test', 'password' => 'secret123']);

        $this->google('pots@example.test', as: 'buyer')->assertRedirect('/account');
        $this->assertTrue(Auth::guard('customer')->check());
        $this->assertFalse(Auth::guard('merchant')->check());

        $this->google('pots@example.test')->assertRedirect('/merchant');
        $this->assertTrue(Auth::guard('merchant')->check());
        $this->assertFalse(Auth::guard('admin')->check());
        $this->assertFalse(session()->has('login.choice'));
    }

    public function test_an_admin_only_email_does_not_open_the_admin_panel(): void
    {
        Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->google('boss@example.test')->assertRedirect('/merchant/register');
        $this->assertFalse(Auth::guard('admin')->check());
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_sign_up_with_google_skips_the_code_and_the_password(): void
    {
        Mail::fake();
        $this->google('New@Example.test')->assertRedirect('/merchant/register');
        $this->assertFalse(Auth::guard('merchant')->check());
        $this->get('/merchant/register')->assertOk()->assertSee('new@example.test')->assertSee(__('panel.merchant.google_note'))
            ->assertDontSee('id="r-password"', false)->assertDontSee('تأكيد البريد الإلكتروني');

        $this->form()->assertSet('contact_name', 'سارة أحمد')->assertSet('email', 'new@example.test')
            ->call('next')->assertHasNoErrors()->assertSet('step', 'files')
            ->set('files.cr', $this->pdf())->set('files.id', $this->pdf())->set('files.iban', $this->pdf())
            ->call('submit')->assertHasErrors(['terms' => 'accepted'])
            ->set('terms', true)->call('submit')->assertHasNoErrors()->assertRedirect('/merchant/status');

        Mail::assertNothingOutgoing();
        $user = MerchantUser::query()->where('email', 'new@example.test')->sole();
        $this->assertSame(['g-9', true], [$user->google_id, $user->is_primary]);
        // Still waits for the super admin (D-030).
        $this->assertSame(MerchantStatus::Pending, $user->merchant->status);
        $this->get('/merchant')->assertRedirect('/merchant/status');
        $this->assertNull(app(MerchantGoogle::class)->signUp());

        Auth::guard('merchant')->logout();
        $this->google('new@example.test')->assertRedirect('/merchant');
        $this->assertSame($user->id, Auth::guard('merchant')->id());
    }

    public function test_the_google_email_cannot_be_swapped_in_the_form(): void
    {
        $this->google('new@example.test');
        $this->form()->set('email', 'victim@example.test')->call('next')->assertSet('step', 'files')->assertSet('email', 'new@example.test');
    }

    public function test_sign_up_by_email_is_one_press_away_and_the_google_account_expires(): void
    {
        $this->google('new@example.test');
        $this->form()->call('withoutGoogle')->assertSet('googleId', '')->assertSet('email', '')
            ->assertSee('id="r-password"', false)
            ->set('email', 'shop@example.test')->call('next')->assertHasErrors(['password'])->assertSet('step', 'data');
        $this->assertNull(app(MerchantGoogle::class)->signUp());

        $this->google('new@example.test');
        $this->travel(MerchantGoogle::SIGN_UP_MINUTES + 1)->minutes();
        Livewire::test(Register::class)->assertSet('googleId', '')->assertSet('email', '');
    }

    public function test_a_new_email_drops_the_old_google_account(): void
    {
        $user = $this->merchantUser();
        $this->google('pots@example.test');
        $this->app['env'] = 'local';
        Livewire::actingAs($user->fresh(), 'merchant')->test(Account::class)
            ->set('new_email', 'fresh@example.test')->call('sendCode')->assertHasNoErrors()
            ->set('code', '1234')->call('confirmEmail')->assertHasNoErrors();
        $this->assertSame(['fresh@example.test', null], [$user->fresh()->email, $user->fresh()->google_id]);
    }
}
