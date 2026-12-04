<?php

namespace App\Account;

use Illuminate\Contracts\Session\Session;

/**
 * The signed-in customer, kept in the session by phone number only.
 * Placeholder until real sign-in with SMS codes in section 07.
 */
final class Customer
{
    private const KEY = 'customer.phone';

    public function __construct(private readonly Session $session) {}

    public function phone(): ?string
    {
        return $this->session->get(self::KEY);
    }

    public function check(): bool
    {
        return $this->phone() !== null;
    }

    public function owns(string $phone): bool
    {
        return $this->phone() === $phone;
    }

    public function login(string $phone): void
    {
        $this->session->migrate(true);
        $this->session->put(self::KEY, $phone);
    }

    public function logout(): void
    {
        $this->session->forget(self::KEY);
        $this->session->migrate(true);
    }
}
