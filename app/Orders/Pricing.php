<?php

namespace App\Orders;

use App\Enums\CommissionType;
use App\Support\Money;

/**
 * The money rules of an order (docs/06-orders.md, part 4), in minor units of the
 * store currency (halalas for the riyal). Rounding is to the nearest unit, half up.
 */
final class Pricing
{
    /** Tax on one unit: price × rate, e.g. 149.00 at 15% is 22.35. Zero when the rate is zero. */
    public static function tax(int $minor, string $rate): int
    {
        return self::round($minor * self::hundredths($rate), 10000);
    }

    /** The tax inside an amount that has it already: 171.35 at 15% holds 22.35. The opposite of tax(). */
    public static function taxInside(int $minor, string $rate): int
    {
        return self::round($minor * self::hundredths($rate), 10000 + self::hundredths($rate));
    }

    /**
     * Commission on a line, before tax (D-070): a percent of price × quantity,
     * or a fixed amount per unit (D-060). None for the owner's products (D-074).
     */
    public static function commission(int $unitMinor, int $qty, ?CommissionType $type, ?string $value): int
    {
        if ($type === null || $value === null) {
            return 0;
        }
        if ($type === CommissionType::Fixed) {
            return Money::toMinor(Money::fromStored($value)) * $qty;
        }

        // The percent is stored with three decimals, e.g. "10.000".
        return self::round($unitMinor * $qty * self::thousandths($value), 100000);
    }

    /** "15.00" or "15" to 1500. */
    private static function hundredths(string $rate): int
    {
        [$whole, $part] = array_pad(explode('.', $rate, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad(substr($part, 0, 2), 2, '0');
    }

    /** "10.000" to 10000. */
    private static function thousandths(string $value): int
    {
        [$whole, $part] = array_pad(explode('.', $value, 2), 2, '');

        return (int) $whole * 1000 + (int) str_pad(substr($part, 0, 3), 3, '0');
    }

    private static function round(int $numerator, int $denominator): int
    {
        return intdiv($numerator + intdiv($denominator, 2), $denominator);
    }
}
