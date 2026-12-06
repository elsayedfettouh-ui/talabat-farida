<?php

namespace App\Livewire\Admin;

use App\Auth\AdminPending;
use App\Auth\Throttle;
use App\Auth\TwoFactor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/** Second step on every sign-in: app code or one recovery code (D-045, D-084). */
class TwoFactorChallenge extends Component
{
    public string $code = '';

    public function verify(TwoFactor $twoFactor)
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-001).
        $this->resetErrorBag();
        $admin = AdminPending::get();
        if (! $admin || ! $admin->hasTwoFactor()) {
            return $this->redirect(route('admin.login'));
        }
        $key = Throttle::key('admin-2fa', (string) $admin->id);
        if ($wait = Throttle::wait($key)) {
            $this->addError('code', __('panel.throttled', ['s' => $wait]));

            return;
        }

        $code = trim($this->code);
        $ok = $twoFactor->checkCode($admin->two_factor_secret, preg_replace('/\s/', '', $code))
            || $twoFactor->useRecoveryCode($admin, $code);
        if (! $ok) {
            Throttle::hit($key);
            $this->code = '';
            $this->addError('code', __('panel.admin.wrong_code'));

            return;
        }
        Throttle::clear($key);

        AdminPending::forget();
        Auth::guard('admin')->login($admin);
        session()->regenerate();
        session()->put('admin.seen', now()->getTimestamp());

        return $this->redirect(session()->pull('url.intended', route('admin.home')));
    }

    public function render(): View
    {
        return view('livewire.admin.two-factor-challenge');
    }
}
