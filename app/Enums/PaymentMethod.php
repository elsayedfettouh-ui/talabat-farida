<?php

namespace App\Enums;

use App\Payments\Moyasar;

/**
 * Payment methods at checkout (D-139): cash on delivery, and card through Moyasar
 * (mada, Visa, Mastercard and Apple Pay on one page). Card shows only when it can work
 * (docs/07-payments-shipping.md, part 3).
 */
enum PaymentMethod: string
{
    case Cod = 'cod';
    case Card = 'card';

    public function enabled(): bool
    {
        return $this === self::Cod || Moyasar::available();
    }

    public function label(): string
    {
        return __('store.pay.'.$this->value.'.name');
    }
}
