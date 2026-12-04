<?php

namespace App\Enums;

/** Sub-order steps shown to the buyer: received, shipped, delivered. */
enum MerchantOrderStatus: string
{
    case New = 'new';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
}
