<?php

namespace App\Support;

/** Customer input helpers: Arabic digits to Western digits, phone clean-up. */
final class Digits
{
    /** An Egyptian mobile number: 11 digits starting with 01 (D-230). */
    public const PHONE_PATTERN = '/^01\d{9}$/';

    public static function western(string $value): string
    {
        return strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }

    /**
     * Western digits without spaces, dashes or brackets, and the country code turned back
     * into the leading 0: "٠١٠ ١٢٣-٤٥٦٧٨" and "+20 10 1234 5678" both become "01012345678".
     */
    public static function phone(string $value): string
    {
        $digits = preg_replace('/[\s()\-]/u', '', self::western(trim($value)));

        return preg_replace('/^(?:\+|00)20(?=1\d{9}$)/', '0', $digits);
    }
}
