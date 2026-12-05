<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Stored amounts (three decimals, D-077) as whole thousandths, for exact sums
 * without floats or extensions: "149.000" is 149000.
 */
final class Amount
{
    public static function milli(string $amount): int
    {
        if (! preg_match('/^(-?)(\d+)(?:\.(\d{1,3}))?$/', $amount, $m)) {
            throw new InvalidArgumentException("Invalid amount: {$amount}");
        }
        $value = (int) $m[2] * 1000 + (int) str_pad($m[3] ?? '0', 3, '0');

        return $m[1] === '-' ? -$value : $value;
    }

    public static function stored(int $milli): string
    {
        $sign = $milli < 0 ? '-' : '';
        $milli = abs($milli);

        return $sign.intdiv($milli, 1000).'.'.str_pad((string) ($milli % 1000), 3, '0', STR_PAD_LEFT);
    }

    /** Minor units of the store currency (e.g. halalas) to thousandths. */
    public static function fromMinor(int $minor, ?int $decimals = null): int
    {
        return $minor * 10 ** (3 - ($decimals ?? Currency::decimals()));
    }

    /** Thousandths to minor units of the store currency; stored amounts always fit (D-073). */
    public static function toMinor(int $milli, ?int $decimals = null): int
    {
        return intdiv($milli, 10 ** (3 - ($decimals ?? Currency::decimals())));
    }

    public static function add(string ...$amounts): string
    {
        return self::stored(array_sum(array_map(self::milli(...), $amounts)));
    }

    public static function sub(string $a, string $b): string
    {
        return self::stored(self::milli($a) - self::milli($b));
    }
}
