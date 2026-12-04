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

    public function quantity(string $sku): int
    {
        return $this->lines()[$sku] ?? 0;
    }

    /** Set a line's quantity; zero or less removes the line. */
    public function set(string $sku, int $qty): void
    {
        $lines = $this->lines();
        if ($qty > 0) {
            $lines[$sku] = $qty;
        } else {
            unset($lines[$sku]);
        }
        $this->session->put(self::KEY, $lines);
    }
}
