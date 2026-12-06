<?php

namespace App\Livewire\Merchant;

use App\Auth\CodeNotSent;
use App\Auth\CodeResult;
use App\Auth\PhoneCodes;
use App\Auth\Throttle;
use App\Enums\CodeGuard;
use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The signed-in account's own name, email and phone (docs/13-merchant.md, part 3.8, D-118).
 * A new phone changes only after the code sent to it. The store's contact phone and
 * email are separate and do not change here.
 */
class Account extends Component
{
    use MerchantScreen;

    public string $name = '';

    public string $email = '';

    public string $new_phone = '';

    public string $code = '';

    /** The new phone a code was sent to. */
    #[Locked]
    public string $pending = '';

    public function mount(): void
    {
        $user = $this->user();
        $this->name = $user->name;
        $this->email = $user->email;
    }

    public function save(): void
    {
        $user = $this->user();
        $this->name = trim($this->name);
        $this->email = mb_strtolower(trim($this->email));
        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191', Rule::unique('merchant_users', 'email')->ignore($user->id)],
        ], [], ['name' => __('merchant.staff.name'), 'email' => __('merchant.staff.email')]);

        $user->fill(['name' => $this->name, 'email' => $this->email])->save();
        $this->dispatch('toast', message: __('admin.saved'));
    }

    public function sendCode(PhoneCodes $codes): void
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-002).
        $this->resetErrorBag();
        $user = $this->user();
        $this->new_phone = Digits::phone($this->new_phone);
        $this->validate([
            'new_phone' => ['required', 'regex:'.Digits::PHONE_PATTERN, Rule::unique('merchant_users', 'phone')->ignore($user->id)],
        ], [], ['new_phone' => __('merchant.account.new_phone')]);
        if ($this->new_phone === $user->phone) {
            $this->addError('new_phone', __('merchant.account.same_phone'));

            return;
        }
        if (! $codes->available()) {
            $this->addError('new_phone', __('store.login.errors.unavailable'));

            return;
        }

        $key = Throttle::key('merchant-send', $this->new_phone);
        if ($wait = Throttle::wait($key)) {
            $this->addError('new_phone', __('panel.throttled', ['s' => $wait]));

            return;
        }
        Throttle::hit($key);
        try {
            $wait = $codes->send($this->new_phone, CodeGuard::Merchant);
        } catch (CodeNotSent $e) {
            $this->addError('new_phone', $e->getMessage());

            return;
        }
        if ($wait) {
            $this->addError('new_phone', __('store.login.resend_in', ['s' => $wait]));

            return;
        }
        $this->pending = $this->new_phone;
        $this->code = '';
        $this->dispatch('toast', message: __('merchant.account.code_sent'));
    }

    public function confirmPhone(PhoneCodes $codes): void
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-002).
        $this->resetErrorBag();
        $user = $this->user();
        if ($this->pending === '') {
            return;
        }
        $this->code = Digits::western(trim($this->code));
        $key = Throttle::key('merchant-verify', $this->pending);
        if ($wait = Throttle::wait($key)) {
            $this->addError('code', __('panel.throttled', ['s' => $wait]));

            return;
        }
        $result = preg_match('/^\d{4}$/', $this->code) ? $codes->verify($this->pending, CodeGuard::Merchant, $this->code) : CodeResult::Wrong;
        if ($result !== CodeResult::Ok) {
            Throttle::hit($key);
            $this->addError('code', __($result === CodeResult::Renew ? 'store.login.errors.renew' : 'store.login.errors.wrong'));

            return;
        }
        Throttle::clear($key);

        $this->validate(['pending' => [Rule::unique('merchant_users', 'phone')->ignore($user->id)]], [], ['pending' => __('merchant.account.new_phone')]);
        $user->forceFill(['phone' => $this->pending])->save();
        $this->pending = '';
        $this->new_phone = '';
        $this->code = '';
        $this->dispatch('toast', message: __('merchant.account.phone_saved'));
    }

    public function cancelPhone(): void
    {
        $this->pending = '';
        $this->code = '';
        $this->resetErrorBag();
    }

    public function render(): View
    {
        return view('livewire.merchant.account', ['user' => $this->user()]);
    }
}
