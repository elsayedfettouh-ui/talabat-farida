<?php

namespace App\Support;

use App\Models\Setting;

/**
 * The currency the super admin picks for the whole store (D-062, D-096).
 * Changing it changes the name only, never the stored numbers (D-073).
 */
final class Currency
{
    /** code => [Arabic name, symbol, decimals shown] */
    public const LIST = [
        'SAR' => ['الريال السعودي', 'ر.س', 2],
        'AED' => ['الدرهم الإماراتي', 'د.إ', 2],
        'QAR' => ['الريال القطري', 'ر.ق', 2],
        'OMR' => ['الريال العماني', 'ر.ع', 3],
        'KWD' => ['الدينار الكويتي', 'د.ك', 3],
        'BHD' => ['الدينار البحريني', 'د.ب', 3],
        'EGP' => ['الجنيه المصري', 'ج.م', 2],
        'USD' => ['الدولار الأمريكي', '$', 2],
    ];

    public const DEFAULT = 'EGP';

    private static ?string $current = null;

    public static function code(): string
    {
        if (self::$current === null) {
            $code = Setting::read('currency', self::DEFAULT);
            self::$current = isset(self::LIST[$code]) ? $code : self::DEFAULT;
        }

        return self::$current;
    }

    public static function symbol(?string $code = null): string
    {
        return self::LIST[$code ?? self::code()][1];
    }

    public static function decimals(?string $code = null): int
    {
        return self::LIST[$code ?? self::code()][2];
    }

    public static function name(string $code): string
    {
        return self::LIST[$code][0];
    }

    /** Forget the cached code, after the setting changes. */
    public static function forget(): void
    {
        self::$current = null;
    }
}
