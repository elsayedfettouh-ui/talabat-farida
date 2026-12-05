<?php

namespace App\Auth;

use Illuminate\Support\Facades\RateLimiter;

/** Five failed tries a minute per account and device, then a one-minute wait (D-091). */
final class Throttle
{
    public const MAX = 5;

    public const DECAY = 60;

    public static function key(string $action, string $who): string
    {
        return $action.'|'.mb_strtolower($who).'|'.request()->ip();
    }

    /** Seconds to wait, or 0 when another try is allowed. */
    public static function wait(string $key): int
    {
        return RateLimiter::tooManyAttempts($key, self::MAX) ? max(1, RateLimiter::availableIn($key)) : 0;
    }

    public static function hit(string $key): void
    {
        RateLimiter::hit($key, self::DECAY);
    }

    public static function clear(string $key): void
    {
        RateLimiter::clear($key);
    }
}
