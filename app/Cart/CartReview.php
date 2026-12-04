<?php

namespace App\Cart;

/** The cart checked against the catalog, ready to show or to check out. */
final class CartReview
{
    /**
     * @param  list<CartLine>  $lines
     * @param  list<string>  $notices  Messages about price or stock changes.
     * @param  int  $totalMinor  Sum of available lines, in halalas.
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
}
