<?php

namespace App\Orders;

use App\Enums\CouponType;
use App\Models\Coupon;
use App\Support\Amount;
use App\Support\Currency;
use App\Support\Digits;
use App\Support\Money;

/**
 * Checks a coupon code and works out its discount (docs/15-pre-launch.md, parts 21.2 and 21.3).
 * The discount is on the products only, at the prices the buyer sees (tax included), never on
 * shipping; the store pays it (D-394). Amounts are in minor units of the store currency.
 */
final class Coupons
{
    /** Where a code from a ?coupon= link waits for checkout (part 21.5). */
    public const SESSION = 'coupon';

    /** "welcome١٠ " becomes "WELCOME10". */
    public static function normalize(string $code): string
    {
        return mb_strtoupper(trim(Digits::western($code)));
    }

    /**
     * The coupon for a code, if the buyer may use it now; inside the order transaction it is locked
     * first, so two orders at once cannot pass its limit.
     *
     * @param  int  $productsMinor  The products before the coupon, tax included.
     * @param  string|null  $phone  The buyer's phone, for "once per phone"; null skips that check.
     *
     * @throws CouponRefused with the message the buyer sees.
     */
    public function check(string $code, int $productsMinor, ?string $phone, bool $lock = false): Coupon
    {
        $code = self::normalize($code);
        $coupon = preg_match(Coupon::CODE, $code)
            ? Coupon::query()->where('code', $code)->when($lock, fn ($q) => $q->lockForUpdate())->first()
            : null;
        if (! $coupon) {
            throw new CouponRefused(__('store.coupon.invalid'));
        }
        if (! $coupon->is_active || $coupon->starts_at->isFuture() || ($coupon->ends_at !== null && $coupon->ends_at->isPast())) {
            throw new CouponRefused(__('store.coupon.unavailable'));
        }
        if ($coupon->max_uses !== null && $coupon->uses() >= $coupon->max_uses) {
            throw new CouponRefused(__('store.coupon.used_up'));
        }
        if ($phone !== null && $coupon->once_per_phone && $coupon->usingOrders()->where('phone', $phone)->exists()) {
            throw new CouponRefused(__('store.coupon.used_before'));
        }
        if ($coupon->min_order !== null && $productsMinor < Money::toMinor(Money::fromStored((string) $coupon->min_order))) {
            throw new CouponRefused(__('store.coupon.min_order', ['amount' => Money::fromStored((string) $coupon->min_order).' '.Currency::symbol()]));
        }

        return $coupon;
    }

    /** The discount on these products: a percent rounded to the nearest unit, or a fixed amount up to the products. */
    public static function discount(Coupon $coupon, int $productsMinor): int
    {
        if ($coupon->type === CouponType::Percent) {
            // value in thousandths: 10% is 10000, so minor × 10000 / 100000.
            return min($productsMinor, intdiv($productsMinor * Amount::milli((string) $coupon->value) + 50_000, 100_000));
        }

        return min($productsMinor, Money::toMinor(Money::fromStored((string) $coupon->value)));
    }

    /**
     * The discount over the shipments, in proportion to their products; what is left over from rounding
     * goes to the last one, so the parts add up to the discount exactly (part 21.3).
     *
     * @param  list<int>  $products  Each shipment's products, tax included.
     * @return list<int>
     */
    public static function split(int $discount, array $products): array
    {
        $all = array_sum($products);
        if ($all <= 0 || $discount <= 0) {
            return array_fill(0, count($products), 0);
        }
        $parts = array_map(fn (int $p) => intdiv($discount * $p, $all), $products);
        $parts[count($parts) - 1] += $discount - array_sum($parts);

        return $parts;
    }
}
