<?php

namespace App\Livewire;

use App\Account\Customer;
use App\Auth\CodeNotSent;
use App\Auth\CodeResult;
use App\Auth\PhoneCodes;
use App\Auth\Throttle;
use App\Enums\CodeGuard;
use App\Models\Customer as CustomerModel;
use App\Models\MerchantUser;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One sign-in for buyers, merchants and their staff (docs/12-accounts.md, part 9, D-193):
 * phone and a 4-digit code for everyone, or email and password for merchant accounts.
 * After the code the number decides where it goes; a number that is both a merchant and a
 * buyer picks one (D-196). The admin keeps its own page (D-194).
 * Codes go to the log on local and staging (D-080).
 */
class Login extends Component
{
    public const RESEND_AFTER = PhoneCodes::RESEND_AFTER;

    /** Seconds the merchant-or-buyer choice stays open after a correct code (part 9). */
    public const CHOICE_SECONDS = 300;

    /** "phone" or "email". */
    public string $tab = 'phone';

    public string $phone = '';

    public string $code = '';

    public string $email = '';

    public string $password = '';

    public bool $remember = true;

    /** The number the code was sent to; empty while asking for the number. */
    #[Locked]
    public string $sentTo = '';

    #[Locked]
    public int $sentAt = 0;

    /** The merchant's store name while the number picks merchant or buyer; empty otherwise. */
    #[Locked]
    public string $choosing = '';

    public function show(string $tab): void
    {
        $this->tab = $tab === 'email' ? 'email' : 'phone';
        $this->resetErrorBag();
    }

    public function send(PhoneCodes $codes): void
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-001).
        $this->resetErrorBag();
        $this->phone = Digits::phone($this->phone);
        $this->dispatch('form-checked');
        if (! preg_match(Digits::PHONE_PATTERN, $this->phone)) {
            $this->addError('phone', __('store.login.errors.phone'));

            return;
        }
        if (! $codes->available()) {
            $this->addError('phone', __('store.login.errors.unavailable'));

            return;
        }
        $key = Throttle::key('customer-send', $this->phone);
        if ($wait = Throttle::wait($key)) {
            $this->addError('phone', __('store.login.errors.throttled', ['s' => $wait]));

            return;
        }
        Throttle::hit($key);

        try {
            $codes->send($this->phone, CodeGuard::Customer);
        } catch (CodeNotSent $e) {
            $this->addError('phone', $e->getMessage());

            return;
        }
        $this->sentTo = $this->phone;
        $this->sentAt = time();
        $this->code = '';
        $this->dispatch('step-changed');
    }

    public function resend(PhoneCodes $codes): void
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-001).
        $this->resetErrorBag();
        if ($this->sentTo === '' || $this->choosing !== '' || time() - $this->sentAt < self::RESEND_AFTER) {
            return;
        }
        $key = Throttle::key('customer-send', $this->sentTo);
        if ($wait = Throttle::wait($key)) {
            $this->addError('code', __('store.login.errors.throttled', ['s' => $wait]));

            return;
        }
        Throttle::hit($key);

        try {
            $sent = $codes->send($this->sentTo, CodeGuard::Customer) === 0;
        } catch (CodeNotSent $e) {
            $this->addError('code', $e->getMessage());

            return;
        }
        if ($sent) {
            $this->sentAt = time();
            $this->code = '';
            $this->resetErrorBag();
            $this->dispatch('toast', message: __('store.login.resent'));
        }
    }

    public function changeNumber(): void
    {
        session()->forget('login.choice');
        $this->reset('sentTo', 'sentAt', 'code', 'choosing');
        $this->resetErrorBag();
        $this->dispatch('step-changed');
    }

    public function verify(Customer $customer, PhoneCodes $codes)
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-001).
        $this->resetErrorBag();
        $this->code = Digits::western(trim($this->code));
        $this->dispatch('form-checked');
        if ($this->sentTo === '' || $this->choosing !== '' || ! $codes->available()) {
            return $this->changeNumber();
        }
        if (! preg_match('/^\d{4}$/', $this->code)) {
            $this->addError('code', __('store.login.errors.code'));

            return;
        }
        $key = Throttle::key('customer-verify', $this->sentTo);
        if ($wait = Throttle::wait($key)) {
            $this->addError('code', __('store.login.errors.throttled', ['s' => $wait]));

            return;
        }

        $result = $codes->verify($this->sentTo, CodeGuard::Customer, $this->code);
        if ($result !== CodeResult::Ok) {
            Throttle::hit($key);
            $this->addError('code', __($result === CodeResult::Renew ? 'store.login.errors.renew' : 'store.login.errors.wrong'));

            return;
        }
        Throttle::clear($key);

        // The number decides where it goes (part 9).
        $merchant = MerchantUser::query()->where('phone', $this->sentTo)->first();
        if (! $merchant) {
            return $this->asBuyer($customer, $this->sentTo);
        }
        $isBuyer = CustomerModel::query()->where('phone', $this->sentTo)->exists();
        if (! $isBuyer || $this->wantsMerchantPage()) {
            return $this->asMerchant($merchant);
        }

        // Both: the code is confirmed, so the number may now be told it is a merchant (D-196).
        session()->put('login.choice', ['phone' => $this->sentTo, 'until' => now()->getTimestamp() + self::CHOICE_SECONDS]);
        $this->choosing = (string) $merchant->merchant?->trade_name;
        $this->dispatch('step-changed');
    }

    /** "merchant" or "buyer", after a correct code for a number that is both. */
    public function choose(string $as, Customer $customer)
    {
        $choice = session()->pull('login.choice');
        if ($this->choosing === '' || ! is_array($choice) || $choice['phone'] !== $this->sentTo || $choice['until'] < now()->getTimestamp()) {
            $this->changeNumber();
            $this->addError('phone', __('store.login.errors.choice_expired'));

            return;
        }

        $merchant = $as === 'merchant' ? MerchantUser::query()->where('phone', $this->sentTo)->first() : null;

        return $merchant ? $this->asMerchant($merchant) : $this->asBuyer($customer, $this->sentTo);
    }

    /** Email and password, for merchant and staff accounts only (D-195). */
    public function loginWithPassword()
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-001).
        $this->resetErrorBag();
        $this->email = mb_strtolower(trim($this->email));
        $key = Throttle::key('merchant-password', $this->email);
        if ($wait = Throttle::wait($key)) {
            $this->addError('email', __('panel.throttled', ['s' => $wait]));

            return;
        }

        if (! Auth::guard('merchant')->attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            Throttle::hit($key);
            $this->password = '';
            $this->addError('email', __('panel.wrong_login'));

            return;
        }
        Throttle::clear($key);
        session()->regenerate();

        return $this->redirect($this->intended('merchant'));
    }

    public function render(): View
    {
        return view('livewire.login', [
            'wait' => max(0, self::RESEND_AFTER - (time() - $this->sentAt)),
        ]);
    }

    private function asBuyer(Customer $customer, string $phone)
    {
        $customer->login($phone);
        session()->flash('toast', __('store.login.done'));

        return $this->redirect($this->intended('buyer'));
    }

    private function asMerchant(MerchantUser $user)
    {
        Auth::guard('merchant')->login($user, $this->remember);
        session()->regenerate();

        return $this->redirect($this->intended('merchant'));
    }

    /** The page asked for before signing in, when it belongs to the type that signed in (D-198). */
    private function intended(string $as): string
    {
        $url = session()->pull('url.intended');
        $area = is_string($url) ? self::area($url) : null;

        if ($as === 'merchant') {
            return $area === 'merchant' ? $url : route('merchant.home');
        }

        return $area === 'store' ? $url : route('account');
    }

    private function wantsMerchantPage(): bool
    {
        $url = session()->get('url.intended');

        return is_string($url) && self::area($url) === 'merchant';
    }

    /** "merchant", "admin" or "store", by the address path. */
    private static function area(string $url): string
    {
        $path = '/'.ltrim((string) parse_url($url, PHP_URL_PATH), '/');

        return match (true) {
            (bool) preg_match('#^/merchant(/|$)#', $path) => 'merchant',
            (bool) preg_match('#^/admin(/|$)#', $path) => 'admin',
            default => 'store',
        };
    }
}
