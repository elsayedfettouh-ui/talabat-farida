<?php

namespace App\Enums;

/** How the buyer sent the deposit of a special request, outside the store (docs/15-pre-launch.md, part 58.9, D-553). */
enum DepositMethod: string
{
    case InstaPay = 'instapay';
    case Wallet = 'wallet';
    case Bank = 'bank';

    public function label(): string
    {
        return __('special.methods.'.$this->value);
    }
}
