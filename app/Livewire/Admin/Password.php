<?php

namespace App\Livewire\Admin;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Livewire\Component;

/** A staff account changes its first password, before the panel opens (docs/08-admin.md, part 6.1, D-509). */
class Password extends Component
{
    public string $password = '';

    public string $password_confirmation = '';

    public function boot(): void
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin && $admin->must_change_password && ! $admin->suspended_at, 403);
    }

    public function save()
    {
        $this->validate(['password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()]]);

        $guard = Auth::guard('admin');
        $admin = $guard->user();
        $admin->forceFill(['password' => $this->password, 'must_change_password' => false])->save();
        session()->regenerate();
        // Keep this session; other sessions of the account end at their next request (auth.session).
        session()->put('password_hash_admin', $guard->hashPasswordForCookie($admin->getAuthPassword()));

        session()->flash('toast', __('panel.merchant.password_saved'));

        return $this->redirect(route('admin.home'));
    }

    public function render(): View
    {
        return view('livewire.merchant.password', ['forced' => true]);
    }
}
