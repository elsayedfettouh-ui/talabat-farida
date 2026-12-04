<?php

namespace App\Enums;

/** Merchant registration files (D-044, D-055, D-066). */
enum DocumentType: string
{
    case CommercialRegister = 'cr';
    case Identity = 'id';
    case Iban = 'iban';
    case Vat = 'vat';
    case Extra = 'extra';
}
