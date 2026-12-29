<?php

namespace App\Orders;

use App\Models\SpecialRequest;
use App\Support\Amount;
use App\Support\Money;
use Carbon\Carbon;

/**
 * What goes back to the buyer when a special request with a deposit is cancelled (docs/15-pre-launch.md, part 58.9, D-554):
 * all of it within three days of paying, less a percent of the price after that, and all of it when the reason is the store's.
 * The texts the buyer reads take their numbers from here.
 */
final class SpecialRefund
{
    /** Days after the deposit with no fee, then the last day of the smaller one. */
    public const FREE_DAYS = 3;

    public const MID_DAYS = 7;

    /** Percents of the price, without the delivery. */
    public const MID_PERCENT = 5;

    public const LATE_PERCENT = 10;

    /** The buyer changed their mind, the store is late or cancels, or the product is faulty or was damaged on the way. */
    public const CHANGED = 'changed';

    public const STORE = 'store';

    public const FAULTY = 'faulty';

    public const WHY = [self::CHANGED, self::STORE, self::FAULTY];

    /** The fee's percent today, for a deposit paid on that Cairo day (Y-m-d). */
    public static function percent(string $paidOn): int
    {
        $days = (int) Carbon::parse($paidOn, 'UTC')->diffInDays(Carbon::parse(now()->display()->toDateString(), 'UTC'));

        return match (true) {
            $days <= self::FREE_DAYS => 0,
            $days <= self::MID_DAYS => self::MID_PERCENT,
            default => self::LATE_PERCENT,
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
        $percent = $why === self::CHANGED ? self::percent($request->paidOn()) : 0;
        $fee = min($paid, Pricing::tax(Money::toMinor(Money::fromStored((string) $request->price)), (string) $percent));

        return [
            'refund_percent' => $percent,
            'refund_fee' => Amount::stored(Amount::fromMinor($fee)),
            'refund_due' => Amount::stored(Amount::fromMinor($paid - $fee)),
        ];
    }

    /** @return array<string, int> The numbers the texts use. */
    public static function numbers(): array
    {
        return ['free' => self::FREE_DAYS, 'from' => self::FREE_DAYS + 1, 'to' => self::MID_DAYS, 'mid' => self::MID_PERCENT, 'late' => self::LATE_PERCENT];
    }

    /** @return list<string> The rules as the buyer reads them, one a line. */
    public static function terms(): array
    {
        $numbers = collect(self::numbers())->mapWithKeys(fn (int $n, string $key) => [':'.$key => (string) $n])->all();

        return array_map(fn (string $line) => strtr($line, $numbers), __('special.policy.lines'));
    }
}
