<?php

namespace App\Orders;

use App\Models\Governorate;
use App\Models\MerchantShippingRate;
use App\Models\Product;
use App\Models\Setting;
use App\Support\Amount;
use App\Support\Money;

/**
 * Shipping prices by governorate, weight and size (docs/14-egypt.md, part 5.1, D-510 to D-512).
 * A merchant's own price comes first, never above the super admin's limit; without one the
 * store's price is used. The product page, the cart, checkout and the order all ask here.
 */
final class ShippingRates
{
    /** Kilograms the first price covers. */
    public const BASE_KG = 'shipping_base_kg';

    public const DEFAULT_BASE_KG = 5;

    /** The most a merchant may charge, as stored amounts; empty means no limit. */
    public const MAX_FEE = 'shipping_max_fee';

    public const MAX_EXTRA_KG = 'shipping_max_extra_kg_fee';

    /** Cubic centimetres counted as one kilogram, the usual figure of shipping companies. */
    public const CM3_PER_KG = 5000;

    public static function baseKg(): int
    {
        return (int) Setting::read(self::BASE_KG, (string) self::DEFAULT_BASE_KG);
    }

    /** A limit in minor units, or null when there is none. */
    public static function limit(string $key): ?int
    {
        $stored = Setting::read($key);

        return $stored === null || $stored === '' ? null : self::minor($stored);
    }

    /** One piece in grams: its weight, or its size turned into weight when that is more. No weight counts as zero. */
    public static function grams(Product $product): int
    {
        return self::gramsOf($product->weight, $product->length, $product->width, $product->height);
    }

    public static function gramsOf(?string $weight, ?int $length, ?int $width, ?int $height): int
    {
        $actual = $weight === null ? 0 : Amount::milli($weight);
        $volume = $length && $width && $height ? $length * $width * $height * 1000 : 0;

        return max($actual, intdiv($volume + self::CM3_PER_KG - 1, self::CM3_PER_KG));
    }

    /**
     * @param  list<int>  $merchantIds
     * @return array<int, ShippingRate> Merchant id => its rate to this governorate.
     */
    public static function to(Governorate $governorate, array $merchantIds): array
    {
        $own = MerchantShippingRate::query()->where('governorate_id', $governorate->id)
            ->whereIn('merchant_id', $merchantIds)->get()->keyBy('merchant_id');
        $rates = [];
        foreach ($merchantIds as $id) {
            $rates[$id] = $own->has($id) ? self::own($own[$id]) : self::store($governorate);
        }

        return $rates;
    }

    /**
     * One merchant's rates to every open governorate it delivers to. The settings are read once, not once
     * for each governorate (docs/15-pre-launch.md, part 49).
     *
     * @return list<ShippingRate>
     */
    public static function everywhere(int $merchantId): array
    {
        $own = MerchantShippingRate::query()->where('merchant_id', $merchantId)->get()->keyBy('governorate_id');
        $baseKg = self::baseKg();
        $limits = $own->isEmpty() ? [] : [self::limit(self::MAX_FEE), self::limit(self::MAX_EXTRA_KG)];
        $rates = Governorate::forCheckout()->map(fn (Governorate $g) => $own->has($g->id)
            ? self::own($own[$g->id], $baseKg, $limits) : self::store($g, $baseKg));

        return $rates->filter(fn (ShippingRate $rate) => $rate->delivers)->values()->all();
    }

    /** The store's price, from the shipping page of the admin panel. */
    public static function store(Governorate $governorate, ?int $baseKg = null): ShippingRate
    {
        return new ShippingRate(self::minor($governorate->shipping_fee), self::minor($governorate->extra_kg_fee), $baseKg ?? self::baseKg(), $governorate->delivery_days);
    }

    /**
     * A merchant's price, brought down to the limit when the super admin lowered it since.
     *
     * @param  array{0: ?int, 1: ?int}|array{}  $limits  The two limits, when they were read already.
     */
    public static function own(MerchantShippingRate $rate, ?int $baseKg = null, array $limits = []): ShippingRate
    {
        [$maxFee, $maxExtraKg] = $limits ?: [self::limit(self::MAX_FEE), self::limit(self::MAX_EXTRA_KG)];

        return new ShippingRate(
            min(self::minor($rate->shipping_fee), $maxFee ?? PHP_INT_MAX),
            min(self::minor($rate->extra_kg_fee), $maxExtraKg ?? PHP_INT_MAX),
            $baseKg ?? self::baseKg(),
            $rate->delivery_days,
            $rate->is_active,
            own: true,
        );
    }

    private static function minor(string $stored): int
    {
        return Money::toMinor(Money::fromStored($stored));
    }
}
