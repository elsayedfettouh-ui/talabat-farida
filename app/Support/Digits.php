<?php

namespace App\Support;

/** Customer input helpers: Arabic digits to Western digits, phone clean-up. */
final class Digits
{
    public const PHONE_PATTERN = '/^\+?\d{8,15}$/';

    public static function western(string $value): string
    {
        return strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }

    /** Western digits without spaces, dashes or brackets, e.g. "٠٥٥ ١٢٣-٤٥٦٧" → "0551234567". */
    public static function phone(string $value): string
    {
        return preg_replace('/[\s()\-]/u', '', self::western(trim($value)));
    }
}
