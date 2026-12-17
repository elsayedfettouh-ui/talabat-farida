<?php

namespace App\Enums;

/** States of one merchant's part of an order (docs/06-orders.md, part 2, D-122, D-125). */
enum MerchantOrderStatus: string
{
    case New = 'new';
    // Confirmed with the buyer by the store, before any merchant ships (docs/15-pre-launch.md, part 20, D-407).
    case Confirmed = 'confirmed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    /** The four steps on the tracking page (D-014, D-413). */
    public const STEPS = [self::New, self::Confirmed, self::Shipped, self::Delivered];

    /** Not shipped yet: the buyer may still cancel (D-124). */
    public const BEFORE_SHIPPING = [self::New, self::Confirmed];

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
