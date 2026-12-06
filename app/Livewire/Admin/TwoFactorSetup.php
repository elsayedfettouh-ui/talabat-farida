<?php

namespace App\Livewire\Admin;

use App\Auth\AdminPending;
use App\Auth\Throttle;
use App\Auth\TwoFactor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** First sign-in: scan the QR code, confirm one code, then see the recovery codes once (D-045, D-084). */
class TwoFactorSetup extends Component
{
    public string $code = '';

    /** @var list<string> Shown once after confirming. */
    #[Locked]
    public array $recovery = [];

    public function confirm(TwoFactor $twoFactor): void
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-001).
        $this->resetErrorBag();
        $admin = AdminPending::get();
        $secret = session('admin.setup_secret');
        if (! $admin || ! $secret) {
            $this->redirect(route('admin.login'));

            return;
        }
        $key = Throttle::key('admin-2fa', (string) $admin->id);
        if ($wait = Throttle::wait($key)) {
            $this->addError('code', __('panel.throttled', ['s' => $wait]));

            return;
        }

        if (! $twoFactor->checkCode($secret, preg_replace('/\D/', '', $this->code))) {
            Throttle::hit($key);
            $this->addError('code', __('panel.admin.wrong_code'));

            return;
        }
        Throttle::clear($key);

        $this->recovery = $twoFactor->newRecoveryCodes();
        $twoFactor->enable($admin, $secret, $this->recovery);
        AdminPending::forget();
        Auth::guard('admin')->login($admin);
        session()->regenerate();
        session()->put('admin.seen', now()->getTimestamp());
    }

    public function finish()
    {
        return $this->redirect(route('admin.home'));
    }

    public function render(TwoFactor $twoFactor): View
    {
        $qr = null;
        $secret = null;
        if (! $this->recovery) {
            $admin = AdminPending::get();
            if ($admin) {
                $secret = session('admin.setup_secret') ?? tap($twoFactor->newSecret(), fn ($s) => session()->put('admin.setup_secret', $s));
                $qr = $twoFactor->qrSvg($admin, $secret);
            }
        }

        return view('livewire.admin.two-factor-setup', ['qr' => $qr, 'secret' => $secret]);
    }
}
