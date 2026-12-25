<?php

namespace App\Livewire\Merchant;

use App\Auth\CodeNotSent;
use App\Auth\CodeResult;
use App\Auth\EmailCodes;
use App\Auth\Throttle;
use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The signed-in account's own name, phone and email (docs/13-merchant.md, part 3.8, D-118).
 * The email signs in, so a new one changes only after the code sent to it; the name and
 * phone change at once (docs/14-egypt.md, part 3). The store's contact phone and email are
 * separate and do not change here.
 */
class Account extends Component
{
    use MerchantScreen;

    public string $name = '';

    public string $phone = '';

    public string $new_email = '';

    public string $code = '';

    /** The new email a code was sent to. */
    #[Locked]
    public string $pending = '';

    public function mount(): void
    {
        $user = $this->user();
        $this->name = $user->name;
        $this->phone = (string) $user->phone;
    }

    public function save(): void
    {
        $user = $this->user();
        $this->name = trim($this->name);
        $this->phone = Digits::phone($this->phone);
        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:'.Digits::PHONE_PATTERN, Rule::unique('merchant_users', 'phone')->ignore($user->id)],
        ], [], ['name' => __('merchant.staff.name'), 'phone' => __('merchant.staff.phone')]);

        $user->fill(['name' => $this->name, 'phone' => $this->phone])->save();
        $this->dispatch('form-saved');
        $this->dispatch('toast', message: __('admin.saved'));
    }

    public function sendCode(EmailCodes $codes): void
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-002).
        $this->resetErrorBag();
        $user = $this->user();
        $this->new_email = mb_strtolower(trim($this->new_email));
        $this->validate([
            'new_email' => ['required', 'email:rfc', 'max:191', Rule::unique('merchant_users', 'email')->ignore($user->id)],
        ], [], ['new_email' => __('merchant.account.new_email')]);
        if ($this->new_email === $user->email) {
            $this->addError('new_email', __('merchant.account.same_email'));

            return;
        }

        $key = Throttle::key('merchant-send', $this->new_email);
        if ($wait = Throttle::wait($key)) {
            $this->addError('new_email', __('panel.throttled', ['s' => $wait]));

            return;
        }
        Throttle::hit($key);
        try {
            $wait = $codes->send($this->new_email, EmailCodes::EMAIL_CHANGE);
        } catch (CodeNotSent $e) {
            $this->addError('new_email', $e->getMessage());

            return;
        }
        if ($wait) {
            $this->addError('new_email', __('merchant.code.resend_in', ['s' => $wait]));

            return;
        }
        $this->pending = $this->new_email;
        $this->code = '';
        $this->dispatch('toast', message: __('merchant.account.code_sent'));
    }

    public function confirmEmail(EmailCodes $codes): void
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
        $result = preg_match('/^\d{4}$/', $this->code) ? $codes->verify($this->pending, EmailCodes::EMAIL_CHANGE, $this->code) : CodeResult::Wrong;
        if ($result !== CodeResult::Ok) {
            Throttle::hit($key);
            $this->addError('code', __($result === CodeResult::Renew ? 'merchant.code.errors.renew' : 'merchant.code.errors.wrong'));

            return;
        }
        Throttle::clear($key);

        $this->validate(['pending' => [Rule::unique('merchant_users', 'email')->ignore($user->id)]], [], ['pending' => __('merchant.account.new_email')]);
        // The Google account of the old email no longer signs in; the new one links itself (D-502).
        $user->fill(['email' => $this->pending])->forceFill(['google_id' => null])->save();
        $this->pending = '';
        $this->new_email = '';
        $this->code = '';
        $this->dispatch('toast', message: __('merchant.account.email_saved'));
    }

    public function cancelEmail(): void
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
