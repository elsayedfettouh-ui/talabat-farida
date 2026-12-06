<?php

namespace App\Livewire;

use App\Account\Customer;
use App\Auth\CodeNotSent;
use App\Auth\CodeResult;
use App\Auth\PhoneCodes;
use App\Auth\Throttle;
use App\Enums\CodeGuard;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Buyer sign-in with phone number and a 4-digit code (docs/12-accounts.md, part 3).
 * Codes go to the log on local and staging (D-080); production refuses until section 07.
 */
class Login extends Component
{
    public const RESEND_AFTER = PhoneCodes::RESEND_AFTER;

    public string $phone = '';

    public string $code = '';

    /** The number the code was "sent" to; empty while asking for the number. */
    #[Locked]
    public string $sentTo = '';

    #[Locked]
    public int $sentAt = 0;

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
        if ($this->sentTo === '' || time() - $this->sentAt < self::RESEND_AFTER) {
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
        $this->reset('sentTo', 'sentAt', 'code');
        $this->resetErrorBag();
        $this->dispatch('step-changed');
    }

    public function verify(Customer $customer, PhoneCodes $codes)
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-001).
        $this->resetErrorBag();
        $this->code = Digits::western(trim($this->code));
        $this->dispatch('form-checked');
        if ($this->sentTo === '' || ! $codes->available()) {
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

        $customer->login($this->sentTo);
        session()->flash('toast', __('store.login.done'));

        return $this->redirect(session()->pull('url.intended', url('/account')));
    }

    public function render(): View
    {
        return view('livewire.login', [
            'wait' => max(0, self::RESEND_AFTER - (time() - $this->sentAt)),
        ]);
    }
}
