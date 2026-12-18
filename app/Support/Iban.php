<?php

namespace App\Support;

/**
 * An IBAN for the admin log: the first 4 and the last 4 only, e.g. EG38•••••0002
 * (docs/15-pre-launch.md, part 36, D-482). Screens show the full number (D-483).
 */
final class Iban
{
    public static function mask(?string $iban): ?string
    {
        if ($iban === null || mb_strlen($iban) <= 8 || str_contains($iban, '•')) {
            return $iban;
        }

        return mb_substr($iban, 0, 4).'•••••'.mb_substr($iban, -4);
    }
}
