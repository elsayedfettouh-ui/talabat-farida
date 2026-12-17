<?php

namespace App\Orders;

use App\Models\Setting;
use App\Support\Money;

/**
 * Free shipping above an amount (docs/15-pre-launch.md, part 23; D-416 to D-423). One amount for every
 * governorate, set in the admin settings; empty turns it off. It is measured on the whole order's products,
 * tax included, less the coupon, and makes every shipment's shipping free, its tax too.
 */
final class FreeShipping
{
    public const KEY = 'free_shipping_from';

    /** The amount as stored ("1000.000"), or null when the offer is off. */
    public static function stored(): ?string
    {
        $value = Setting::read(self::KEY);

        return $value === null || $value === '' ? null : (string) $value;
    }

    /** The amount in minor units, or null when the offer is off. */
    public static function fromMinor(): ?int
    {
        $stored = self::stored();

        return $stored === null ? null : Money::toMinor(Money::fromStored($stored));
    }

    /** True when products worth this much (after the coupon) ship free. */
    public static function applies(int $productsMinor): bool
    {
        $from = self::fromMinor();

        return $from !== null && $productsMinor > 0 && $productsMinor >= $from;
    }

    /** How much more the buyer needs for free shipping; 0 when reached or off. */
    public static function missingMinor(int $productsMinor): int
    {
        $from = self::fromMinor();

        return $from === null ? 0 : max(0, $from - $productsMinor);
    }
}
