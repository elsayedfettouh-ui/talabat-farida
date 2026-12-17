<?php

namespace App\Enums;

/** A coupon takes a percent of the products, or a fixed amount off them (docs/15-pre-launch.md, part 21.2). */
enum CouponType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';

    public function label(): string
    {
        return __('admin.coupons.types.'.$this->value);
    }
}
