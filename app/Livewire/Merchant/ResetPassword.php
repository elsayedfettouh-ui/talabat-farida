<?php

namespace App\Livewire\Merchant;

use App\Models\MerchantUser;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * A new password from the emailed link (docs/14-egypt.md, part 3, D-224). Other sessions of
 * the account end at their next request (auth.session). The account signs in on /login after.
 */
class ResetPassword extends Component
{
    #[Locked]
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = mb_strtolower((string) request()->query('email', ''));
    }

    public function save()
    {
        $this->resetErrorBag();
        $this->email = mb_strtolower(trim($this->email));
        $this->validate([
            'email' => ['required', 'email:rfc', 'max:191'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ], [], ['email' => __('panel.email'), 'password' => __('panel.password')]);

        $status = Password::broker('merchant_users')->reset(
            ['email' => $this->email, 'password' => $this->password, 'password_confirmation' => $this->password_confirmation, 'token' => $this->token],
            function (MerchantUser $user, string $password) {
                $user->password = $password;
                $user->must_change_password = false;
                $user->setRememberToken(null);
                $user->save();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            $this->password = $this->password_confirmation = '';
            $this->addError('email', __('panel.merchant.reset.invalid'));

            return;
        }

        session()->flash('toast', __('panel.merchant.reset.done'));
        // Back on /login with the merchant tab open (D-245).
        session()->flash('login.tab', 'email');

        return $this->redirect(route('login'));
    }

    public function render(): View
    {
        return view('livewire.merchant.reset-password');
    }
}
