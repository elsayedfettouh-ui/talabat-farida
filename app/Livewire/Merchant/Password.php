<?php

namespace App\Livewire\Merchant;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Livewire\Component;

/**
 * Change password (docs/12-accounts.md, part 5), forced for staff on first sign-in (D-089).
 * A forgotten password is reset by a link by email (ForgotPassword, ResetPassword).
 */
class Password extends Component
{
    public string $password = '';

    public string $password_confirmation = '';

    public function save()
    {
        $this->validate(['password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()]]);

        $user = Auth::guard('merchant')->user();
        $user->password = $this->password;
        $user->must_change_password = false;
        $user->save();
        session()->regenerate();
        // Keep this session; other sessions of the account end at their next request (auth.session).
        $guard = Auth::guard('merchant');
        session()->put('password_hash_merchant', $guard->hashPasswordForCookie($user->getAuthPassword()));

        session()->flash('toast', __('panel.merchant.password_saved'));

        return $this->redirect(route('merchant.home'));
    }

    public function render(): View
    {
        return view('livewire.merchant.password', [
            'forced' => Auth::guard('merchant')->user()->must_change_password,
        ]);
    }
}
