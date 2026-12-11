<?php

namespace App\Account;

use App\Models\Customer as CustomerModel;
use Illuminate\Support\Facades\Auth;

/**
 * The signed-in buyer on the "customer" guard (docs/12-accounts.md, part 3), signed in with
 * Google (docs/14-egypt.md, part 2, D-223).
 */
final class Customer
{
    public function user(): ?CustomerModel
    {
        return Auth::guard('customer')->user();
    }

    public function email(): ?string
    {
        return $this->user()?->email;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Signs in with a Google account: by its Google id, else by the same email, else a new
     * buyer (docs/14-egypt.md, part 2). "Remember me" when asked (D-090).
     */
    public function loginWithGoogle(string $googleId, string $email, ?string $name, bool $remember): CustomerModel
    {
        $email = mb_strtolower($email);
        $customer = CustomerModel::withTrashed()->where('google_id', $googleId)->first()
            ?? CustomerModel::withTrashed()->where('email', $email)->first()
            ?? new CustomerModel;
        if ($customer->trashed()) {
            $customer->restore();
        }
        $customer->fill(['google_id' => $googleId, 'email' => $email]);
        if (! $customer->name && $name) {
            $customer->name = mb_substr($name, 0, 100);
        }
        $customer->save();

        Auth::guard('customer')->login($customer, $remember);
        session()->regenerate();

        return $customer;
    }

    /** Signs out and keeps the cart (the session id still changes). */
    public function logout(): void
    {
        Auth::guard('customer')->logout();
        session()->migrate(true);
    }
}
