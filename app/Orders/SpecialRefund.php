<?php

namespace App\Orders;

use App\Models\Setting;
use App\Models\SpecialRequest;
use App\Support\Amount;
use App\Support\Money;
use Carbon\Carbon;

/**
 * What goes back to the buyer when a special request with a deposit is cancelled (docs/15-pre-launch.md, part 58.9, D-554):
 * all of it in the first days after paying, less a percent of the price after that, and all of it when the reason is the
 * store's. The days and the percents are in /admin/settings; a request keeps the ones it was offered with (part 58.10, D-557).
 * The texts the buyer reads take their numbers from here.
 */
final class SpecialRefund
{
    /**
     * free: days after the deposit with no fee. to: the last day of the first fee. mid and late: the two fees, percents of
     * the price without the delivery. Each with its settings key.
     */
    public const KEYS = ['free' => 'special_refund_free_days', 'to' => 'special_refund_mid_days', 'mid' => 'special_refund_mid_percent', 'late' => 'special_refund_late_percent'];

    /** As the lawyer gave them (D-554). */
    public const DEFAULTS = ['free' => 3, 'to' => 7, 'mid' => 5, 'late' => 10];

    /** The buyer changed their mind, the store is late or cancels, or the product is faulty or was damaged on the way. */
    public const CHANGED = 'changed';

    public const STORE = 'store';

    public const FAULTY = 'faulty';

    public const WHY = [self::CHANGED, self::STORE, self::FAULTY];

    /** @return array{free: int, to: int, mid: int, late: int} The terms in the settings now. */
    public static function current(): array
    {
        return collect(self::KEYS)->map(fn (string $key, string $name) => (int) Setting::read($key, (string) self::DEFAULTS[$name]))->all();
    }

    /** @return array{free: int, to: int, mid: int, late: int} The terms of one request: what it was offered with. */
    public static function termsOf(?SpecialRequest $request): array
    {
        $kept = $request?->refund_terms;

        return $kept ? array_map(intval(...), array_replace(self::DEFAULTS, array_intersect_key($kept, self::DEFAULTS))) : self::current();
    }

    /**
     * The fee's percent today.
     *
     * @param  string  $paidOn  The Cairo day of the deposit, Y-m-d.
     * @param  array{free: int, to: int, mid: int, late: int}  $terms
     */
    public static function percent(string $paidOn, array $terms): int
    {
        $days = (int) Carbon::parse($paidOn, 'UTC')->diffInDays(Carbon::parse(now()->display()->toDateString(), 'UTC'));

        return match (true) {
            $days <= $terms['free'] => 0,
            $days <= $terms['to'] => $terms['mid'],
            default => $terms['late'],
        };
    }

    /**
     * In stored amounts. The fee is never more than the deposit.
     *
     * @return array{refund_percent: int, refund_fee: string, refund_due: string}
     */
    public static function of(SpecialRequest $request, string $why): array
    {
        $paid = Money::toMinor(Money::fromStored((string) $request->paid()));
        $percent = $why === self::CHANGED ? self::percent($request->paidOn(), self::termsOf($request)) : 0;
        $fee = self::fee($request, $paid, $percent);

        return [
            'refund_percent' => $percent,
            'refund_fee' => Amount::stored(Amount::fromMinor($fee)),
            'refund_due' => Amount::stored(Amount::fromMinor($paid - $fee)),
        ];
    }

    /** What would go back of the deposit asked for, less a fee of this percent, in stored form: what the price message says. */
    public static function left(SpecialRequest $request, int $percent): string
    {
        $deposit = Money::toMinor(Money::fromStored((string) ($request->deposit ?? '0.000')));

        return Amount::stored(Amount::fromMinor($deposit - self::fee($request, $deposit, $percent)));
    }

    /** A percent of the price without the delivery, never more than what was paid. In the smallest unit. */
    private static function fee(SpecialRequest $request, int $paid, int $percent): int
    {
        return min($paid, Pricing::tax(Money::toMinor(Money::fromStored((string) $request->price)), (string) $percent));
    }

    /** @return array<string, int|string> What the texts put in their places, for one request or for new ones. */
    public static function numbers(?SpecialRequest $request = null): array
    {
        $terms = self::termsOf($request);

        return ['free' => trans_choice('special.policy.days', $terms['free'], ['n' => $terms['free']]), 'from' => $terms['free'] + 1] + $terms;
    }

    /** @return list<string> The rules as the buyer reads them, one a line: for one request, only the ones with its numbers. */
    public static function terms(?SpecialRequest $request = null): array
    {
        $numbers = collect(self::numbers($request))->mapWithKeys(fn (int|string $n, string $key) => [':'.$key => (string) $n])->all();

        $lines = array_map(fn (string $line) => strtr($line, $numbers), __('special.policy.lines'));

        return $request ? array_slice($lines, 0, 3) : $lines;
    }
}
