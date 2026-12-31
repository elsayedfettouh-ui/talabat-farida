<?php

namespace App\Orders;

use App\Content\Content;
use App\Content\Places;
use App\Models\SpecialRequest;
use App\Support\Currency;
use App\Support\Language;
use App\Support\Money;

/**
 * The cancel terms of special requests as the buyer reads them: on /request, on the page of a request, and in one line on a
 * product brought on request (docs/15-pre-launch.md, part 58.13, D-562). The words are written in /admin/content/special_cancel,
 * and the days and percents come from SpecialRefund, so they are always the ones a cancel uses.
 */
final class CancelTerms
{
    public const PAGE = 'special_cancel';

    /** What each place is, with its name in the Arabic text and in the English one. */
    public const PLACES = [
        'free' => [Language::ARABIC => 'أيام الاسترداد الكامل', Language::ENGLISH => 'free days'],
        'from' => [Language::ARABIC => 'أول يوم للخصم', Language::ENGLISH => 'first fee day'],
        'to' => [Language::ARABIC => 'آخر يوم للخصم الأول', Language::ENGLISH => 'last day of first fee'],
        'mid' => [Language::ARABIC => 'نسبة الخصم الأول', Language::ENGLISH => 'first fee'],
        'late' => [Language::ARABIC => 'نسبة الخصم الثاني', Language::ENGLISH => 'second fee'],
        // One made-up product, to show the terms in pounds. Only among the other terms: a request has its own numbers.
        'price' => [Language::ARABIC => 'سعر المثال', Language::ENGLISH => 'example price'],
        'deposit' => [Language::ARABIC => 'عربون المثال', Language::ENGLISH => 'example deposit'],
        'mid_left' => [Language::ARABIC => 'يرجع بعد الخصم الأول', Language::ENGLISH => 'back after first fee'],
        'late_left' => [Language::ARABIC => 'يرجع بعد الخصم الثاني', Language::ENGLISH => 'back after second fee'],
    ];

    public const EXAMPLE = ['price', 'deposit', 'mid_left', 'late_left'];

    /** The fields with places, and the ones each must have: without its number a term says nothing. */
    public const MUST = ['free' => ['free'], 'mid' => ['to', 'mid'], 'late' => ['to', 'late'], 'more' => [], 'short' => ['free']];

    public static function title(): string
    {
        return self::text('title');
    }

    /** One line, for the page of a product brought on request. */
    public static function short(): string
    {
        return self::filled('short');
    }

    /** @return list<string> One a line: for one request, only the three with its own numbers. */
    public static function lines(?SpecialRequest $request = null): array
    {
        $lines = array_map(fn (string $field) => self::filled($field, $request), ['free', 'mid', 'late']);
        if ($request) {
            return $lines;
        }

        // The page puts the points itself.
        $more = array_map(fn (string $line) => trim(preg_replace('/^\s*[•*-]\s*/u', '', $line)), explode("\n", self::filled('more')));

        return [...$lines, ...array_values(array_filter($more, fn (string $line) => $line !== ''))];
    }

    /** @return array<string, bool> The places a field may have in a language, and whether it must. */
    public static function places(string $field, string $language): array
    {
        return collect(self::PLACES)
            ->reject(fn (array $names, string $place) => $field !== 'more' && in_array($place, self::EXAMPLE, true))
            ->mapWithKeys(fn (array $names, string $place) => [$names[$language] => in_array($place, self::MUST[$field], true)])->all();
    }

    /** @return array<string, string> What goes in each place, by its name in this language. */
    public static function values(?SpecialRequest $request = null): array
    {
        $amount = fn (?string $stored) => Money::fromStored((string) $stored).' '.Currency::symbol();
        $terms = SpecialRefund::numbers($request);
        $example = QuoteMessage::sample();
        $values = [
            'free' => $terms['free'],
            'from' => $terms['from'],
            'to' => $terms['to'],
            'mid' => $terms['mid'].'%',
            'late' => $terms['late'].'%',
            'price' => $amount($example->price),
            'deposit' => $amount($example->deposit),
            'mid_left' => $amount(SpecialRefund::left($example, SpecialRefund::current()['mid'])),
            'late_left' => $amount(SpecialRefund::left($example, SpecialRefund::current()['late'])),
        ];
        $language = Language::english() ? Language::ENGLISH : Language::ARABIC;

        return collect($values)->mapWithKeys(fn (int|string $value, string $place) => [self::PLACES[$place][$language] => (string) $value])->all();
    }

    private static function filled(string $field, ?SpecialRequest $request = null): string
    {
        return Places::fill(self::text($field), self::values($request));
    }

    private static function text(string $field): string
    {
        return Content::field(self::PAGE, $field) ?: Content::defaults()[Content::localized(self::PAGE)]['fields'][$field];
    }
}
