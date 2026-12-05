<?php

namespace App\Account;

use App\Models\Customer as CustomerModel;
use Illuminate\Support\Facades\Auth;

/**
 * The signed-in buyer on the "customer" guard (docs/12-accounts.md, part 3).
 * Orders stay in the session until section 06, so pages ask for the phone.
 */
final class Customer
{
    public function user(): ?CustomerModel
    {
        return Auth::guard('customer')->user();
    }

    public function phone(): ?string
    {
        return $this->user()?->phone;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function owns(string $phone): bool
    {
        return $this->phone() === $phone;
    }

    /** Signs in with a confirmed phone, creating the buyer on first sign-in (D-090: remember me). */
    public function login(string $phone): void
    {
        $customer = CustomerModel::withTrashed()->firstOrCreate(['phone' => $phone]);
        if ($customer->trashed()) {
            $customer->restore();
        }

        Auth::guard('customer')->login($customer, true);
    }

    /** Signs out and keeps the cart (the session id still changes). */
    public function logout(): void
    {
        Auth::guard('customer')->logout();
        session()->migrate(true);
    }
}
