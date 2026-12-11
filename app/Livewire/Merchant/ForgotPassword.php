<?php

namespace App\Livewire\Merchant;

use App\Auth\Throttle;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Livewire\Component;
use Throwable;

/**
 * A forgotten password: a link by email to merchant and staff accounts, valid 60 minutes
 * (docs/14-egypt.md, part 3, D-224). The page says the same thing whether the email has an
 * account or not, so it does not tell who is a merchant.
 */
class ForgotPassword extends Component
{
    public string $email = '';

    public bool $sent = false;

    public function send(): void
    {
        $this->resetErrorBag();
        $this->email = mb_strtolower(trim($this->email));
        $this->validate(['email' => ['required', 'email:rfc', 'max:191']], [], ['email' => __('panel.email')]);

        $key = Throttle::key('merchant-reset', $this->email);
        if ($wait = Throttle::wait($key)) {
            $this->addError('email', __('panel.throttled', ['s' => $wait]));

            return;
        }
        Throttle::hit($key);

        try {
            // "Throttled" and "no such user" get the same answer as "sent".
            Password::broker('merchant_users')->sendResetLink(['email' => $this->email]);
        } catch (Throwable $e) {
            Log::error('Password reset email not sent: '.$e->getMessage());
            $this->addError('email', __('panel.merchant.reset.not_sent'));

            return;
        }
        $this->sent = true;
    }

    public function render(): View
    {
        return view('livewire.merchant.forgot-password');
    }
}
