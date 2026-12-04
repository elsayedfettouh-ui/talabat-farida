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

    public static function format(int $minor): string
    {
        return intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }
}
