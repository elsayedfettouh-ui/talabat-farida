<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Exact money handling without floats. Amounts travel as decimal strings with
 * the decimals of the store currency ("149.00", or "12.500" for the Kuwaiti
 * dinar) and are added up as integers of the smallest unit.
 */
final class Money
{
    public static function toMinor(string $amount, ?int $decimals = null): int
    {
        $d = $decimals ?? Currency::decimals();
        if (! preg_match('/^(\d+)(?:\.(\d{1,'.$d.'}))?$/', $amount, $m)) {
            throw new InvalidArgumentException("Invalid amount: {$amount}");
        }

        return (int) $m[1] * 10 ** $d + (int) str_pad($m[2] ?? '0', $d, '0');
    }

    /**
     * Database amounts have three decimals (D-077), e.g. "149.000". They are
     * shown with the currency's decimals. A non-zero dropped decimal is refused
     * instead of being rounded away (the settings screen blocks that switch).
     */
    public static function fromStored(string $amount, ?int $decimals = null): string
    {
        $d = $decimals ?? Currency::decimals();
        if (! preg_match('/^(\d+)\.(\d{3})$/', $amount, $m)) {
            throw new InvalidArgumentException("Not a stored amount: {$amount}");
        }
        if ($d === 3) {
            return $amount;
        }
        if (substr($m[2], $d) !== str_repeat('0', 3 - $d)) {
            throw new InvalidArgumentException("Amount needs {$d} decimals: {$amount}");
        }

        return $m[1].'.'.substr($m[2], 0, $d);
    }

    /** Amount typed in a form (with the currency's decimals) to the stored form, e.g. "139.5" to "139.500". */
    public static function toStored(string $amount): string
    {
        if (! preg_match('/^(\d+)(?:\.(\d{1,3}))?$/', $amount, $m)) {
            throw new InvalidArgumentException("Invalid amount: {$amount}");
        }

        return ((int) $m[1]).'.'.str_pad($m[2] ?? '', 3, '0');
    }

    /** True if the stored amount fits the given number of decimals, e.g. "149.120" fits 2 and "1.125" does not. */
    public static function fits(string $stored, int $decimals): bool
    {
        return (bool) preg_match('/\.\d{'.$decimals.'}0{'.(3 - $decimals).'}$/', $stored);
    }

    public static function format(int $minor, ?int $decimals = null): string
    {
        $d = $decimals ?? Currency::decimals();
        $unit = 10 ** $d;

        return intdiv($minor, $unit).'.'.str_pad((string) ($minor % $unit), $d, '0', STR_PAD_LEFT);
    }
}
