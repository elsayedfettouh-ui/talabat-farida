<?php

namespace App\Catalog;

/**
 * One sellable variant of a product as the store shows it (D-132):
 * price with tax included (D-130), and the option values that pick it.
 */
final class Variant
{
    /**
     * @param  string  $price  Shown price with tax, in the currency's decimals, e.g. "171.35".
     * @param  string  $basePrice  Price before tax, as the merchant wrote it.
     * @param  list<int>  $values  Option value ids, in option order.
     * @param  ?string  $comparePrice  Price before the discount, with tax like $price, e.g. "171.00"; null when none (D-242, D-244).
     * @param  ?int  $discount  Whole percent off, rounded down, e.g. 20; null under 1% (D-243).
     * @param  bool  $market  $comparePrice is the market price, not a price before a discount (part 56, D-543).
     */
    public function __construct(
        public readonly string $sku,
        public readonly ?string $label,
        public readonly string $price,
        public readonly string $basePrice,
        public readonly int $qty,
        public readonly array $values = [],
        public readonly ?string $comparePrice = null,
        public readonly ?int $discount = null,
        public readonly bool $market = false,
    ) {}
}
