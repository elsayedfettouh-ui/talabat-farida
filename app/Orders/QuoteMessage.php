<?php

namespace App\Orders;

use App\Content\Content;
use App\Enums\SpecialRequestStatus;
use App\Models\SpecialRequest;
use App\Support\Currency;
use App\Support\Money;

/**
 * The WhatsApp message with a special request's price, deposit and cancel terms (docs/15-pre-launch.md, part 58.12, D-561).
 * Its text is written in /admin/content/special_quote. The numbers are never typed there: the text has places like {السعر},
 * and each request puts its own numbers in them.
 */
final class QuoteMessage
{
    /** The page and its field in App\Content\Content. */
    public const PAGE = 'special_quote';

    public const FIELD = 'message';

    /** Longest text, before the numbers go in: the whole message travels in a WhatsApp link. */
    public const MAX = 1200;

    /**
     * Each place, and whether the text must have it. Without a required one the buyer would agree to a price, a time or
     * a cancel fee the message does not say.
     */
    public const PLACES = [
        'اسم العميل' => false,
        'رقم الطلب' => true,
        'المنتج' => true,
        'السعر' => true,
        'التوصيل' => true,
        'العربون' => true,
        'نسبة العربون' => false,
        'الباقي' => true,
        'مدة التوفير' => true,
        'أيام الاسترداد الكامل' => true,
        'أول يوم للخصم' => false,
        'آخر يوم للخصم الأول' => true,
        'نسبة الخصم الأول' => false,
        'يرجع بعد الخصم الأول' => true,
        'نسبة الخصم الثاني' => false,
        'يرجع بعد الخصم الثاني' => true,
        'رابط الشروط' => true,
    ];

    /** The message for one request that has a price. */
    public static function for(SpecialRequest $request): string
    {
        $text = Content::field(self::PAGE, self::FIELD) ?: Content::defaults()[self::PAGE]['fields'][self::FIELD];

        return strtr($text, self::values($request));
    }

    /** @return array<string, string> What goes in each place, as "{place}" => value. */
    public static function values(SpecialRequest $request): array
    {
        $amount = fn (?string $stored) => $stored === null ? '' : Money::fromStored($stored).' '.Currency::symbol();
        $terms = SpecialRefund::numbers($request);
        $values = [
            'اسم العميل' => $request->name,
            'رقم الطلب' => $request->number,
            'المنتج' => $request->title(100),
            'السعر' => $amount($request->price),
            'التوصيل' => __('special.whatsapp.'.($request->free_delivery ? 'delivery_free' : 'delivery_added'), ['city' => $request->city]),
            'العربون' => $amount($request->deposit),
            'نسبة العربون' => $request->deposit_percent.'%',
            'الباقي' => $amount($request->rest()),
            'مدة التوفير' => $request->days ?: SpecialRequests::days(),
            'أيام الاسترداد الكامل' => $terms['free'],
            'أول يوم للخصم' => $terms['from'],
            'آخر يوم للخصم الأول' => $terms['to'],
            'نسبة الخصم الأول' => $terms['mid'].'%',
            'يرجع بعد الخصم الأول' => $amount(SpecialRefund::left($request, $terms['mid'])),
            'نسبة الخصم الثاني' => $terms['late'].'%',
            'يرجع بعد الخصم الثاني' => $amount(SpecialRefund::left($request, $terms['late'])),
            'رابط الشروط' => url('/request#cancel'),
        ];

        return collect($values)->mapWithKeys(fn (mixed $value, string $place) => ['{'.$place.'}' => (string) $value])->all();
    }

    /** What is wrong with a text before it is saved, or null: a place that is not known, or a required one that is gone. */
    public static function problem(string $text): ?string
    {
        $known = array_map(fn (string $place) => '{'.$place.'}', array_keys(self::PLACES));
        $rest = str_replace($known, '', $text);
        if (preg_match('/\{[^{}\n]*\}?|\}/u', $rest, $wrong)) {
            return __('special.admin.quote_unknown', ['place' => $wrong[0]]);
        }

        $gone = array_filter(array_keys(array_filter(self::PLACES)), fn (string $place) => ! str_contains($text, '{'.$place.'}'));

        return $gone ? __('special.admin.quote_missing', ['places' => implode('، ', array_map(fn (string $place) => '{'.$place.'}', $gone))]) : null;
    }

    /** A made-up request at today's percents, for the preview and the list of places. Never saved. */
    public static function sample(): SpecialRequest
    {
        return (new SpecialRequest)->forceFill([
            'number' => 1001,
            'name' => 'أحمد',
            'city' => 'البحيرة',
            'item' => 'ماكينة قهوة',
            'status' => SpecialRequestStatus::New,
        ] + SpecialRequests::offer(Money::toMinor('4200')));
    }
}
