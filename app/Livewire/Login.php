<?php

namespace App\Livewire;

use App\Account\Customer;
use App\Catalog\Catalog;
use App\Orders\OrderStore;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Sign in with phone number and a 4-digit code (docs/05-storefront.md, part 7).
 * Placeholder: no code is sent. On local any 4 digits pass; anywhere else
 * sign-in is refused until the SMS provider in section 07.
 */
class Login extends Component
{
    public const RESEND_AFTER = 30;

    public string $phone = '';

    public string $code = '';

    /** The number the code was "sent" to; empty while asking for the number. */
    #[Locked]
    public string $sentTo = '';

    #[Locked]
    public int $sentAt = 0;

    public function send(): void
    {
        $this->phone = Digits::phone($this->phone);
        $this->dispatch('form-checked');
        if (! preg_match(Digits::PHONE_PATTERN, $this->phone)) {
            $this->addError('phone', __('store.login.errors.phone'));

            return;
        }
        if (! app()->isLocal()) {
            $this->addError('phone', __('store.login.errors.unavailable'));

            return;
        }

        $this->sentTo = $this->phone;
        $this->sentAt = time();
        $this->code = '';
        $this->dispatch('step-changed');
    }

    public function resend(): void
    {
        if ($this->sentTo === '' || time() - $this->sentAt < self::RESEND_AFTER) {
            return;
        }
        $this->sentAt = time();
        $this->dispatch('toast', message: __('store.login.resent'));
    }

    public function changeNumber(): void
    {
        $this->reset('sentTo', 'sentAt', 'code');
        $this->resetErrorBag();
        $this->dispatch('step-changed');
    }

    public function verify(Customer $customer, OrderStore $orders, Catalog $catalog)
    {
        $this->code = Digits::western(trim($this->code));
        $this->dispatch('form-checked');
        if ($this->sentTo === '' || ! app()->isLocal()) {
            return $this->changeNumber();
        }
        if (! preg_match('/^\d{4}$/', $this->code)) {
            $this->addError('code', __('store.login.errors.code'));

            return;
        }

        $customer->login($this->sentTo);
        $orders->addDemoOrders($catalog, $this->sentTo);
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
