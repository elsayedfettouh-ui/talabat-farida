<?php

namespace App\Catalog;

use App\Support\Money;

/**
 * A product as the storefront sees it. Every field comes from the accounting
 * system and is read-only in the store.
 */
final class Product
{
    /**
     * @param  string  $price  Decimal string with two places, e.g. "149.00". Never a float.
     * @param  list<string>  $images
     */
    public function __construct(
        public readonly string $sku,
        public readonly string $name,
        public readonly string $description,
        public readonly string $price,
        public readonly int $qty,
        public readonly string $category,
        public readonly array $images = [],
        public readonly ?string $art = null,
    ) {}

    public function inStock(): bool
    {
        return $this->qty > 0;
    }

    /** Price in halalas, for exact arithmetic. */
    public function priceMinor(): int
    {
        return Money::toMinor($this->price);
    }
}
