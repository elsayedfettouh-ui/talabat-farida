<?php

namespace App\Enums;

/** Payment methods shown at checkout (D-023). */
enum PaymentMethod: string
{
    case Cod = 'cod';
    case Card = 'card';
    case Bank = 'bank';
}
