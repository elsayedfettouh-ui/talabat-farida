<?php

namespace App\Cart;

use App\Catalog\Product;

/** One cart line with the product as it is in the catalog right now. */
final class CartLine
{
    public function __construct(
        public readonly Product $product,
        public readonly int $qty,
    ) {}

    public function available(): bool
    {
        return $this->product->inStock();
    }

    public function canAddMore(): bool
    {
        return $this->qty < $this->product->qty;
    }

    /** Line total in halalas; an unavailable line counts as zero. */
    public function totalMinor(): int
    {
        return $this->available() ? $this->product->priceMinor() * $this->qty : 0;
    }
}
