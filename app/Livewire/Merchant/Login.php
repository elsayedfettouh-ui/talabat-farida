<?php

namespace App\Livewire\Merchant;

use App\Auth\CodeNotSent;
use App\Auth\CodeResult;
use App\Auth\PhoneCodes;
use App\Auth\Throttle;
use App\Enums\CodeGuard;
use App\Models\MerchantUser;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Merchant and staff sign-in (docs/12-accounts.md, part 5): email and password,
 * or phone and code (D-037). The phone tab is also the "forgot password" way in (D-085).
 * An unknown phone gets the same answers as a known one, so accounts are not revealed.
 */
class Login extends Component
{
    /** "email" or "phone". */
    public string $tab = 'email';

    public string $email = '';

    public string $password = '';

    public string $phone = '';

    public string $code = '';

    public bool $remember = true;

    #[Locked]
    public string $sentTo = '';

    public function show(string $tab): void
    {
        $this->tab = $tab === 'phone' ? 'phone' : 'email';
        $this->resetErrorBag();
    }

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

        return $this->done();
    }

    public function send(PhoneCodes $codes): void
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-001).
        $this->resetErrorBag();
        $this->phone = Digits::phone($this->phone);
        if (! preg_match(Digits::PHONE_PATTERN, $this->phone)) {
            $this->addError('phone', __('store.login.errors.phone'));

            return;
        }
        if (! $codes->available()) {
            $this->addError('phone', __('store.login.errors.unavailable'));

            return;
        }
        $key = Throttle::key('merchant-send', $this->phone);
        if ($wait = Throttle::wait($key)) {
            $this->addError('phone', __('panel.throttled', ['s' => $wait]));

            return;
        }
        Throttle::hit($key);

        if (MerchantUser::where('phone', $this->phone)->exists()) {
            try {
                $codes->send($this->phone, CodeGuard::Merchant);
            } catch (CodeNotSent $e) {
                $this->addError('phone', $e->getMessage());

                return;
            }
        }
        $this->sentTo = $this->phone;
        $this->code = '';
        $this->resetErrorBag();
    }

    public function verify(PhoneCodes $codes)
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-001).
        $this->resetErrorBag();
        $this->code = Digits::western(trim($this->code));
        if ($this->sentTo === '' || ! preg_match('/^\d{4}$/', $this->code)) {
            $this->addError('code', __('store.login.errors.code'));

            return;
        }
        $key = Throttle::key('merchant-verify', $this->sentTo);
        if ($wait = Throttle::wait($key)) {
            $this->addError('code', __('panel.throttled', ['s' => $wait]));

            return;
        }

        $user = MerchantUser::where('phone', $this->sentTo)->first();
        $result = $user ? $codes->verify($this->sentTo, CodeGuard::Merchant, $this->code) : CodeResult::Wrong;
        if ($result !== CodeResult::Ok) {
            Throttle::hit($key);
            $this->addError('code', __($result === CodeResult::Renew ? 'store.login.errors.renew' : 'store.login.errors.wrong'));

            return;
        }
        Throttle::clear($key);

        Auth::guard('merchant')->login($user, $this->remember);

        return $this->done();
    }

    public function changeNumber(): void
    {
        $this->reset('sentTo', 'code');
        $this->resetErrorBag();
    }

    public function render(): View
    {
        return view('livewire.merchant.login');
    }

    private function done()
    {
        session()->regenerate();

        return $this->redirect(session()->pull('url.intended', route('merchant.home')));
    }
}
