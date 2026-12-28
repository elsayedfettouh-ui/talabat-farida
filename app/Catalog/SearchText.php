<?php

namespace App\Catalog;

use App\Support\Digits;

/**
 * Arabic search text, prepared the same way for what the buyer typed and for the product
 * (docs/15-pre-launch.md, part 14.3; D-340, D-341, D-343): lower case, Western digits,
 * one alef, ه for ة, ي for ى, no tashkeel or tatweel, no leading "ال" and no plural "ات".
 */
final class SearchText
{
    /**
     * The buyer's words. One-letter words like "و" are dropped unless they are digits,
     * so an empty list means nothing is left to search for.
     *
     * @return list<string>
     */
    public static function words(string $query): array
    {
        $words = array_filter(
            self::split($query),
            fn (string $word) => mb_strlen($word) > 1 || ctype_digit($word),
        );

        return array_values(array_unique($words));
    }

    /** Product text as one line of prepared words, to look the buyer's words up in. */
    public static function prepare(string $text): string
    {
        return implode(' ', self::split($text));
    }

    /** @return list<string> */
    private static function split(string $text): array
    {
        $text = mb_strtolower(Digits::western($text));
        $text = strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي']);
        // Tashkeel (fathatan to sukun) and tatweel.
        $text = preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', $text);

        $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);

        return array_map(self::word(...), $words);
    }

    private static function word(string $word): string
    {
        // "الغلايه" becomes "غلايه"; "الف" stays (D-341).
        if (str_starts_with($word, 'ال') && mb_strlen($word) >= 5) {
            $word = mb_substr($word, 2);
        }
        // "غلايات" becomes "غلاي"; "بات" stays (D-343).
        if (str_ends_with($word, 'ات') && mb_strlen($word) >= 5) {
            $word = mb_substr($word, 0, -2);
        }
        // "blenders" finds "blender"; "glass" stays (docs/15-pre-launch.md, part 54).
        if (preg_match('/^[a-z]{3,}[^s\W]s$/', $word)) {
            $word = substr($word, 0, -1);
        }

        return $word;
    }
}
