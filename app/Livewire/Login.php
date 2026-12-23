<?php

namespace App\Livewire;

use App\Auth\AdminPending;
use App\Auth\Throttle;
use App\Http\Controllers\GoogleController;
use App\Models\Admin;
use App\Models\MerchantUser;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One sign-in page (docs/12-accounts.md, part 9, docs/14-egypt.md, part 2): buyers sign in
 * with Google (D-223), and merchant accounts, staff and the admin with email and password
 * (D-195, D-202, D-224); merchants and staff may use Google too (docs/15-pre-launch.md,
 * part 43, D-501), the admin never. A password that fits both an admin and a merchant picks one (D-203).
 */
class Login extends Component
{
    /** Seconds the admin-or-merchant choice stays open after a right password. */
    public const CHOICE_SECONDS = 300;

    /** "buyer" or "email". */
    public string $tab = 'buyer';

    public string $email = '';

    public string $password = '';

    public bool $remember = true;

    /** The merchant's store name while picking where to go; empty otherwise. */
    #[Locked]
    public string $choosing = '';

    public function mount(): void
    {
        if (self::forStaff()) {
            $this->tab = 'email';
        }
    }

    /** The merchant and admin pages send people here, and a new password from the emailed link does too (D-245). */
    public static function forStaff(): bool
    {
        $url = session()->get('url.intended');

        return session('login.tab') === 'email' || (is_string($url) && in_array(self::area($url), ['merchant', 'admin'], true));
    }

    public function show(string $tab): void
    {
        $this->tab = $tab === 'email' ? 'email' : 'buyer';
        $this->resetErrorBag();
    }

    /** "admin" or "merchant" after a password that fits both (D-203). Open 5 minutes, used once. */
    public function choose(string $as)
    {
        $choice = session()->pull('login.choice');
        $fresh = $this->choosing !== '' && is_array($choice) && $choice['until'] >= now()->getTimestamp()
            && $choice['email'] === $this->email;

        if ($fresh) {
            if ($as === 'admin' && $admin = Admin::query()->whereNull('suspended_at')->find($choice['admin'])) {
                return $this->asAdmin($admin);
            }
            if ($as === 'merchant' && $merchant = MerchantUser::query()->find($choice['merchant'])) {
                return $this->asMerchant($merchant);
            }
        }

        $this->reset('choosing', 'password');
        $this->addError('email', __('store.login.errors.choice_expired_email'));
    }

    /**
     * Email and password, for merchant and staff accounts and the admin (D-195, D-202).
     * One count of wrong tries per email, whatever the account type (D-206).
     */
    public function loginWithPassword()
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-001).
        $this->resetErrorBag();
        $this->email = mb_strtolower(trim($this->email));
        $key = Throttle::key('password-login', $this->email);
        if ($wait = Throttle::wait($key)) {
            $this->addError('email', __('panel.throttled', ['s' => $wait]));

            return;
        }

        $credentials = ['email' => $this->email, 'password' => $this->password];
        $admin = Admin::query()->where('email', $this->email)->first();
        $admin = $admin && Hash::check($this->password, $admin->password) ? $admin : null;
        $merchant = Auth::guard('merchant')->validate($credentials)
            ? MerchantUser::query()->where('email', $this->email)->first()
            : null;

        if (! $admin && ! $merchant) {
            Throttle::hit($key);
            $this->password = '';
            $this->addError('email', __('panel.wrong_login'));

            return;
        }
        Throttle::clear($key);
        $this->password = '';

        // A suspended staff account hears it only after its right password (docs/08-admin.md, part 6.1, D-509).
        if ($admin?->suspended_at) {
            $admin = null;
            if (! $merchant) {
                $this->addError('email', __('panel.admin.suspended'));

                return;
            }
        }

        if ($admin && $merchant) {
            session()->put('login.choice', [
                'email' => $this->email, 'admin' => $admin->id, 'merchant' => $merchant->id,
                'until' => now()->getTimestamp() + self::CHOICE_SECONDS,
            ]);
            $this->choosing = (string) $merchant->merchant?->trade_name;
            $this->dispatch('step-changed');

            return;
        }

        return $admin ? $this->asAdmin($admin) : $this->asMerchant($merchant);
    }

    public function render(): View
    {
        return view('livewire.login', [
            'google' => GoogleController::configured(),
        ]);
    }

    /** The password is right; the second step follows. No "remember me" for the admin (D-204, D-090). */
    private function asAdmin(Admin $admin)
    {
        session()->regenerate();
        $url = session()->get('url.intended');
        if (! is_string($url) || self::area($url) !== 'admin') {
            session()->forget('url.intended');
        }
        AdminPending::put($admin);

        return $this->redirect(route($admin->hasTwoFactor() ? 'admin.two-factor' : 'admin.two-factor.setup'));
    }

    private function asMerchant(MerchantUser $user)
    {
        Auth::guard('merchant')->login($user, $this->remember);
        session()->regenerate();
        $url = session()->pull('url.intended');

        return $this->redirect(is_string($url) && self::area($url) === 'merchant' ? $url : route('merchant.home'));
    }

    /** "merchant", "admin" or "store", by the address path. */
    public static function area(string $url): string
    {
        $path = '/'.ltrim((string) parse_url($url, PHP_URL_PATH), '/');

        return match (true) {
            (bool) preg_match('#^/merchant(/|$)#', $path) => 'merchant',
            (bool) preg_match('#^/admin(/|$)#', $path) => 'admin',
            default => 'store',
        };
    }
}
