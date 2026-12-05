<?php

namespace App\Enums;

/** States of one merchant's part of an order (docs/06-orders.md, part 2, D-122, D-125). */
enum MerchantOrderStatus: string
{
    case New = 'new';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    /** The three steps on the tracking page (D-014). */
    public const STEPS = [self::New, self::Shipped, self::Delivered];

    public function label(): string
    {
        return __('orders.status.'.$this->value);
    }

    /** Position on the way to the buyer; cancelled and returned are off the way. */
    public function step(): ?int
    {
        $i = array_search($this, self::STEPS, true);

        return $i === false ? null : $i;
    }
}
