<?php

namespace App\Enums;

/** Commission set per product at approval (D-060): a percent of the price or a fixed amount per piece. */
enum CommissionType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';
}
