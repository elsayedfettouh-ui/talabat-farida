<?php

namespace App\Livewire\Admin;

use App\Auth\AdminPending;
use App\Auth\Throttle;
use App\Models\Admin;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

/** Super admin password step; the second step follows (docs/12-accounts.md, part 6). No "remember me" (D-090). */
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public function login()
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-001).
        $this->resetErrorBag();
        $this->email = mb_strtolower(trim($this->email));
        $key = Throttle::key('admin-password', $this->email);
        if ($wait = Throttle::wait($key)) {
            $this->addError('email', __('panel.throttled', ['s' => $wait]));

            return;
        }

        $admin = Admin::where('email', $this->email)->first();
        if (! $admin || ! Hash::check($this->password, $admin->password)) {
            Throttle::hit($key);
            $this->password = '';
            $this->addError('email', __('panel.wrong_login'));

            return;
        }
        Throttle::clear($key);

        session()->regenerate();
        AdminPending::put($admin);

        return $this->redirect(route($admin->hasTwoFactor() ? 'admin.two-factor' : 'admin.two-factor.setup'));
    }

    public function render(): View
    {
        return view('livewire.admin.login');
    }
}
