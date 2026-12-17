<?php

namespace App\Orders;

use App\Models\Governorate;

/**
 * The governorate the buyer chose on a product page or at checkout, kept for the session only
 * (docs/15-pre-launch.md, part 24.3; D-427, D-428). Product pages show its shipping, the cart counts it,
 * and checkout starts with it. A governorate closed since then is forgotten.
 */
final class ChosenGovernorate
{
    public const SESSION = 'shipping.governorate';

    public static function get(): ?Governorate
    {
        $name = session(self::SESSION);
        if (! is_string($name) || $name === '') {
            return null;
        }
        $governorate = Governorate::openNamed($name);
        if (! $governorate) {
            session()->forget(self::SESSION);
        }

        return $governorate;
    }

    /** Keeps an open governorate; anything else clears the choice. */
    public static function put(?string $name): ?Governorate
    {
        $governorate = $name ? Governorate::openNamed($name) : null;
        $governorate ? session()->put(self::SESSION, $governorate->name) : session()->forget(self::SESSION);

        return $governorate;
    }
}
