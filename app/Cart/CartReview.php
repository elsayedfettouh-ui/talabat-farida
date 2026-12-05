<?php

namespace App\Cart;

/**
 * The cart checked against the catalog, ready to show or to check out.
 * Products are grouped into shipments, one per merchant, without names (D-126);
 * every amount includes tax (D-130, D-137).
 */
final class CartReview
{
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

    /** Shipping of every shipment, tax included. */
    public function shippingMinor(): int
    {
        return array_sum(array_map(fn (array $lines) => $lines[0]->product->shippingMinor, $this->shipments()));
    }

    /** The tax inside the grand total: products and shipping. */
    public function taxMinor(): int
    {
        $tax = 0;
        foreach ($this->shipments() as $lines) {
            $tax += $lines[0]->product->shippingTaxMinor;
            foreach ($lines as $line) {
                $tax += $line->product->taxMinor * $line->qty;
            }
        }

        return $tax;
    }

    public function grandMinor(): int
    {
        return $this->totalMinor + $this->shippingMinor();
    }
}
