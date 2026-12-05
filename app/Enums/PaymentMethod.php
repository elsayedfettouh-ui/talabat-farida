<?php

namespace App\Enums;

/** Payment methods shown at checkout (D-023). Only cash on delivery works until section 07 (D-131). */
enum PaymentMethod: string
{
    case Cod = 'cod';
    case Card = 'card';
    case Bank = 'bank';

    public function enabled(): bool
    {
        return $this === self::Cod;
    }

    public function label(): string
    {
        return __('store.pay.'.$this->value.'.name');
    }
}
