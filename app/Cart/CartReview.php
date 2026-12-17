<?php

namespace App\Cart;

use App\Models\Governorate;
use App\Models\Setting;
use App\Orders\FreeShipping;
use App\Orders\Pricing;
use App\Support\Money;

/**
 * The cart checked against the catalog, ready to show or to check out.
 * Products are grouped into shipments, one per merchant, without names (D-126);
 * every amount includes tax (D-130, D-137). Shipping is the chosen governorate's price,
 * once per shipment (docs/14-egypt.md, part 5); before a governorate is chosen it is unknown.
 */
final class CartReview
{
    private ?Governorate $governorate = null;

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

    /** One shipment's shipping before tax, in minor units. */
    public function feeMinor(): int
    {
        return $this->governorate ? Money::toMinor(Money::fromStored($this->governorate->shipping_fee)) : 0;
    }

    /** Tax on one shipment's shipping: only for merchants who charge tax (D-173). */
    public function shipmentTaxMinor(array $lines): int
    {
        if ($this->freeShipping()) {
            return 0;
        }

        return $lines[0]->product->taxed ? Pricing::tax($this->feeMinor(), (string) Setting::read('tax_rate', '0.00')) : 0;
    }

    /** One shipment's shipping, tax included. */
    public function shipmentMinor(array $lines): int
    {
        return $this->freeShipping() ? 0 : $this->feeMinor() + $this->shipmentTaxMinor($lines);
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
