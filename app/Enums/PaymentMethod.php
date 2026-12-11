<?php

namespace App\Enums;

/**
 * Payment methods (docs/14-egypt.md, part 6). At launch only cash on delivery is offered (D-217);
 * "card" stays as a value for old orders and for the Egyptian gateway that comes later.
 */
enum PaymentMethod: string
{
    case Cod = 'cod';
    case Card = 'card';

    public function enabled(): bool
    {
        return $this === self::Cod;
    }

    public function label(): string
    {
        return __('store.pay.'.$this->value.'.name');
    }
}
