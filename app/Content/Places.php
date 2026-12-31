<?php

namespace App\Content;

/**
 * Named places inside a text from /admin/content, like {السعر}: the store writes the words, and the numbers go in by
 * themselves (docs/15-pre-launch.md, part 58.12, D-561). Used by the price message and the cancel terms of special requests.
 */
final class Places
{
    /** @param array<string, int|string|null> $values place => what goes in it. In one pass, so a value is never read as a place. */
    public static function fill(string $text, array $values): string
    {
        return strtr($text, collect($values)->mapWithKeys(fn (mixed $value, string $place) => [self::mark($place) => (string) $value])->all());
    }

    /**
     * What is wrong with a text, or null: a place that is not known, or a required one that is gone.
     *
     * @param  array<string, bool>  $places  place => whether the text must have it.
     */
    public static function problem(string $text, array $places): ?string
    {
        $rest = str_replace(array_map(self::mark(...), array_keys($places)), '', $text);
        if (preg_match('/\{[^{}\n]*\}?|\}/u', $rest, $wrong)) {
            return __('admin.content.places.unknown', ['place' => $wrong[0]]);
        }

        $gone = array_filter(array_keys(array_filter($places)), fn (string $place) => ! str_contains($text, self::mark($place)));

        return $gone ? __('admin.content.places.missing', ['places' => implode('، ', array_map(self::mark(...), $gone))]) : null;
    }

    public static function mark(string $place): string
    {
        return '{'.$place.'}';
    }
}
