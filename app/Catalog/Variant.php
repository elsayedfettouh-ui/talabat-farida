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
     */
    public function __construct(
        public readonly string $sku,
        public readonly ?string $label,
        public readonly string $price,
        public readonly string $basePrice,
        public readonly int $qty,
        public readonly array $values = [],
    ) {}
}
