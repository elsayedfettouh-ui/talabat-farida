<?php

namespace App\Cart;

use App\Models\Governorate;
use App\Models\Setting;
use App\Orders\FreeShipping;
use App\Orders\Pricing;
use App\Orders\ShippingRate;
use App\Orders\ShippingRates;
use App\Support\Language;

/**
 * The cart checked against the catalog, ready to show or to check out.
 * Products are grouped into shipments, one per merchant, without names (D-126);
 * every amount includes tax (D-130, D-137). Shipping is the merchant's price to the chosen governorate
 * by the shipment's weight (docs/14-egypt.md, parts 5 and 5.1); before a governorate is chosen it is unknown.
 */
final class CartReview
{
    private ?Governorate $governorate = null;

    /** @var array<int, ShippingRate> Merchant id => its shipping price to the governorate. */
    private array $rates = [];

    /** The coupon applied at checkout, and its discount in minor units (docs/15-pre-launch.md, part 21.5). */
    private ?string $coupon = null;

    private int $discount = 0;

    /**
     * @param  list<CartLine>  $lines
     * @param  list<string>  $notices  Messages about price or stock changes.
     * @param  int  $totalMinor  Sum of available lines, in halalas, tax included.
     * @param  bool  $blocked  True while an unavailable line is in the cart.
     */
    public function __construct(
        public readonly array $lines,
        public readonly array $notices,
        public readonly int $totalMinor,
        public readonly bool $blocked,
    ) {}

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    /** @return list<list<CartLine>> Available lines, one list per merchant, in cart order. */
    public function shipments(): array
    {
        $groups = [];
        foreach ($this->lines as $line) {
            if ($line->available()) {
                $groups[$line->product->merchantId ?? 0][] = $line;
            }
        }

        return array_values($groups);
    }

    /** The same cart priced for one governorate, or with shipping unknown when null. */
    public function to(?Governorate $governorate): self
    {
        $copy = clone $this;
        $copy->governorate = $governorate;
        $copy->rates = $governorate
            ? ShippingRates::to($governorate, array_map(fn (array $lines) => self::merchant($lines), $this->shipments())) : [];

        return $copy;
    }

    /** The governorate shipping is priced for, if any. */
    public function governorate(): ?Governorate
    {
        return $this->governorate;
    }

    /** The same cart with a coupon's discount off the products. */
    public function withCoupon(?string $code, int $discountMinor): self
    {
        $copy = clone $this;
        $copy->coupon = $code;
        $copy->discount = $code === null ? 0 : min($discountMinor, $this->totalMinor);

        return $copy;
    }

    public function coupon(): ?string
    {
        return $this->coupon;
    }

    public function discountMinor(): int
    {
        return $this->discount;
    }

    /** The products less the coupon: what free shipping is measured on (docs/15-pre-launch.md, part 23.2). */
    public function productsAfterDiscountMinor(): int
    {
        return $this->totalMinor - $this->discount;
    }

    /** True when the order reaches the free shipping amount: every shipment ships free (D-417, D-418). */
    public function freeShipping(): bool
    {
        return ! $this->isEmpty() && FreeShipping::applies($this->productsAfterDiscountMinor());
    }

    /** How much more for free shipping; 0 when reached or when the offer is off. */
    public function freeShippingMissingMinor(): int
    {
        return $this->isEmpty() ? 0 : FreeShipping::missingMinor($this->productsAfterDiscountMinor());
    }

    /** True once a governorate is chosen, or when shipping is free anyway, so shipping can be shown. */
    public function shippingKnown(): bool
    {
        return $this->governorate !== null || $this->freeShipping();
    }

    /**
     * One shipment's shipping before tax, in minor units: its merchant's price for the weight of
     * all its pieces together (docs/14-egypt.md, part 5.1, D-510).
     *
     * @param  list<CartLine>  $lines
     */
    public function feeMinor(array $lines): int
    {
        $rate = $this->rates[self::merchant($lines)] ?? null;

        return $rate?->delivers ? $rate->forGrams(self::grams($lines)) : 0;
    }

    /** @param  list<CartLine>  $lines */
    public static function grams(array $lines): int
    {
        return array_sum(array_map(fn (CartLine $line) => $line->product->shipGrams * $line->qty, $lines));
    }

    /** @return list<CartLine> Lines whose merchant does not deliver to the governorate: the order waits until they go (D-511). */
    public function undelivered(): array
    {
        return array_merge([], ...array_filter($this->shipments(), fn (array $lines) => ($this->rates[self::merchant($lines)] ?? null)?->delivers === false));
    }

    /** What to tell the buyer about them, or null. */
    public function undeliveredMessage(): ?string
    {
        $names = array_unique(array_map(fn (CartLine $line) => $line->product->name, $this->undelivered()));

        return $names ? __('store.cart.undelivered', ['name' => Language::place($this->governorate->name), 'products' => Language::join($names)]) : null;
    }

    /** @param  list<CartLine>  $lines */
    private static function merchant(array $lines): int
    {
        return $lines[0]->product->merchantId ?? 0;
    }

    /** Tax on one shipment's shipping: only for merchants who charge tax (D-173). */
    public function shipmentTaxMinor(array $lines): int
    {
        if ($this->freeShipping()) {
            return 0;
        }

        return $lines[0]->product->taxed ? Pricing::tax($this->feeMinor($lines), (string) Setting::read('tax_rate', '0.00')) : 0;
    }

    /** One shipment's shipping, tax included. */
    public function shipmentMinor(array $lines): int
    {
        return $this->freeShipping() ? 0 : $this->feeMinor($lines) + $this->shipmentTaxMinor($lines);
    }

    /** Shipping of every shipment, tax included; zero until a governorate is chosen. */
    public function shippingMinor(): int
    {
        return array_sum(array_map(fn (array $lines) => $this->shipmentMinor($lines), $this->shipments()));
    }

    /** The tax inside the grand total: products and shipping. */
    public function taxMinor(): int
    {
        $tax = 0;
        foreach ($this->shipments() as $lines) {
            $tax += $this->shipmentTaxMinor($lines);
            foreach ($lines as $line) {
                $tax += $line->product->taxMinor * $line->qty;
            }
        }

        return $tax;
    }

    /** What the buyer pays: products less the coupon, plus shipping. */
    public function grandMinor(): int
    {
        return $this->totalMinor - $this->discount + $this->shippingMinor();
    }
}
