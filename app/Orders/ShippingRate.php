<?php

namespace App\Orders;

/** What one merchant's parcel costs to one governorate, before tax (docs/14-egypt.md, part 5.1, D-510). */
final class ShippingRate
{
    /**
     * @param  int  $feeMinor  The price up to the base weight, in minor units.
     * @param  int  $extraKgMinor  The price of each kilogram above it.
     * @param  int  $baseKg  The kilograms the first price covers.
     * @param  ?string  $days  The delivery time as text, e.g. "2 لـ 4 أيام".
     * @param  bool  $delivers  False when the merchant does not deliver there.
     * @param  bool  $own  The merchant's own price, not the store's.
     */
    public function __construct(
        public readonly int $feeMinor,
        public readonly int $extraKgMinor,
        public readonly int $baseKg,
        public readonly ?string $days = null,
        public readonly bool $delivers = true,
        public readonly bool $own = false,
    ) {}

    /** A part of a kilogram counts as a whole one, like shipping companies do. */
    public function forGrams(int $grams): int
    {
        $over = max(0, $grams - $this->baseKg * 1000);

        return $this->feeMinor + intdiv($over + 999, 1000) * $this->extraKgMinor;
    }
}
