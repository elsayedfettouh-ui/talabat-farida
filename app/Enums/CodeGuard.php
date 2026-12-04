<?php

namespace App\Enums;

/** Account types that sign in with a phone code (D-037). */
enum CodeGuard: string
{
    case Customer = 'customer';
    case Merchant = 'merchant';
}
