<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Exact money handling without floats: amounts travel as decimal strings
 * ("149.00") and are added up as integer halalas.
 */
final class Money
{
    public static function toMinor(string $amount): int
    {
        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $amount, $m)) {
            throw new InvalidArgumentException("Invalid amount: {$amount}");
        }

        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
    }

    /**
     * Database amounts have three decimals (D-077), e.g. "149.000". The store
     * shows riyals with two until section 08 adds the currency list, so a
     * non-zero third decimal is refused instead of being rounded away.
     */
    public static function fromStored(string $amount): string
    {
        if (! preg_match('/^(\d+)\.(\d{2})0$/', $amount, $m)) {
            throw new InvalidArgumentException("Amount needs two decimals: {$amount}");
        }

        return $m[1].'.'.$m[2];
    }

    public static function format(int $minor): string
    {
        return intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }
}
