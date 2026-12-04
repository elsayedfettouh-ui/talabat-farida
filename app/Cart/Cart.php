<?php

namespace App\Cart;

use Illuminate\Contracts\Session\Session;

/**
 * Session cart: keeps only SKU and quantity, never a price or a name
 * (docs/05-storefront.md, part 5). Prices are always read from the Catalog.
 */
final class Cart
{
    private const KEY = 'cart.lines';

    public function __construct(private readonly Session $session) {}

    /** @return array<string, int> SKU => quantity */
    public function lines(): array
    {
        return $this->session->get(self::KEY, []);
    }

    public function count(): int
    {
        return array_sum($this->lines());
    }
}
