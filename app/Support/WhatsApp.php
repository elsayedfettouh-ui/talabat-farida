<?php

namespace App\Support;

/**
 * The store's WhatsApp number (docs/15-pre-launch.md, part 16.6; D-363): an Egyptian mobile
 * like 01012345678, or an international number with + and the country code like +966501234567.
 */
final class WhatsApp
{
    /** 01 and 9 digits, or + and 8 to 15 digits. */
    public const PATTERN = '/^(01\d{9}|\+[1-9]\d{7,14})$/';

    /** Western digits without spaces, dashes or brackets: "+٩٦٦ 50-123" becomes "+96650123". */
    public static function clean(string $value): string
    {
        return (string) preg_replace('/[\s()\-]/u', '', Digits::western(trim($value)));
    }

    /**
     * The wa.me link: an Egyptian number gets the country code 20. A message, when given,
     * goes in ?text= for the chat to start with (the floating button, part 17.5).
     */
    public static function link(?string $number, ?string $text = null): ?string
    {
        if (! $number) {
            return null;
        }
        $link = 'https://wa.me/'.(str_starts_with($number, '+') ? substr($number, 1) : '2'.$number);

        return $text === null || $text === '' ? $link : $link.'?text='.rawurlencode($text);
    }
}
