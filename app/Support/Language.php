<?php

namespace App\Support;

use Closure;

/**
 * The store's two languages (docs/15-pre-launch.md, part 54, D-539). Arabic pages keep their addresses and
 * English ones are the same addresses after /en, so links, search engines and shared links know the language.
 * The panels, the emails and everything saved stay Arabic.
 */
final class Language
{
    public const ARABIC = 'ar';

    public const ENGLISH = 'en';

    /** Each language's own name, for the switch. */
    public const NAMES = [self::ARABIC => 'العربية', self::ENGLISH => 'English'];

    /** The first part of every address with an English page; '' is the home page. The rest stay as they are. */
    private const STORE = [
        '', 'products', 'c', 'search', 'cart', 'checkout', 'login', 'logout', 'auth', 'account', 'wishlist', 'track', 'orders', 'request',
        'about', 'contact', 'returns', 'shipping', 'privacy', 'terms',
    ];

    public static function english(): bool
    {
        return app()->getLocale() === self::ENGLISH;
    }

    /** For the page's dir attribute. */
    public static function dir(): string
    {
        return self::english() ? 'ltr' : 'rtl';
    }

    /** The side a line starts from, for a left-to-right field that sits with the text (phones, emails). */
    public static function start(): string
    {
        return self::english() ? 'left' : 'right';
    }

    /** The language the switch goes to. */
    public static function other(): string
    {
        return self::english() ? self::ARABIC : self::ENGLISH;
    }

    /** Every link Laravel builds passes here (AppServiceProvider): on an English page, store links go to /en. */
    public static function path(string $path): string
    {
        return self::english() && self::translated($path) ? rtrim('/'.self::ENGLISH.$path, '/') : $path;
    }

    /** A full address of this store, moved to the page's language: one saved before signing in has no /en. */
    public static function here(string $url): string
    {
        return (string) preg_replace_callback('~^(https?://[^/?#]+)(/[^?#]*)?~', fn (array $m) => $m[1].self::path($m[2] ?? '/'), $url);
    }

    /** This page in a language, without the question part unless asked for. */
    public static function current(string $language, bool $query = false): string
    {
        $address = request()->getRequestUri();

        return self::in($language, fn () => url($query ? $address : (string) strtok($address, '?')));
    }

    /**
     * Runs something in a language and comes back: messages to the store and the merchants are Arabic
     * even when the buyer ordered from an English page.
     *
     * @template T
     *
     * @param  Closure(): T  $do
     * @return T
     */
    public static function in(string $language, Closure $do): mixed
    {
        $before = app()->getLocale();
        app()->setLocale($language);
        try {
            return $do();
        } finally {
            app()->setLocale($before);
        }
    }

    /** @param  list<string>  $parts "أ، ب" or "a, b". */
    public static function join(array $parts): string
    {
        // An address typed in Arabic keeps its own direction inside an English line (first strong isolate, then its end).
        $parts = self::english() ? preg_replace('/^.*\p{Arabic}.*$/su', "\u{2068}$0\u{2069}", $parts) : $parts;

        return implode(self::english() ? ', ' : '، ', $parts);
    }

    /** A governorate as the page shows it. Orders, prices and forms keep its Arabic name. */
    public static function place(string $name): string
    {
        return self::english() ? (__('places')[$name] ?? $name) : $name;
    }

    /** A delivery time as typed in the panel, "2 إلى 4 أيام"; one that is not understood stays as typed. */
    public static function days(?string $text): ?string
    {
        if (! self::english() || $text === null) {
            return $text;
        }
        $clean = trim(Digits::western($text));
        $unit = match (true) {
            (bool) preg_match('/ساع(ة|ات|ه)$/u', $clean) => 'hour',
            (bool) preg_match('/(يوم|يوما|يوماً|يومًا|[أا]يام)$/u', $clean) => 'day',
            default => null,
        };
        if ($unit && preg_match('/^(?:من\s*|خلال\s*)?(\d+)(?:\s*(?:إلى|الى|لـ|ل|-|–)\s*(\d+))?\s*\D+$/u', $clean, $m)) {
            $last = $m[2] ?? $m[1];

            return (isset($m[2]) ? $m[1].' to '.$m[2] : $m[1]).' '.$unit.($last === '1' ? '' : 's');
        }

        return ['يوم واحد' => '1 day', 'يوم' => '1 day', 'يومان' => '2 days', 'يومين' => '2 days', 'نفس اليوم' => 'the same day'][$clean] ?? $text;
    }

    /** dir="auto" on an English page: a product with no English text yet shows its Arabic one, read from the right. */
    public static function auto(): string
    {
        return self::english() ? ' dir="auto"' : '';
    }

    private static function translated(string $path): bool
    {
        $path = ltrim($path, '/');

        // Google's answer comes back to the one address written in its console.
        return in_array(substr($path, 0, strcspn($path, '/?#')), self::STORE, true) && ! str_starts_with($path, 'auth/google/callback');
    }
}
