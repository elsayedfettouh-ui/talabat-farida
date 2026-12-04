<?php

namespace App\Enums;

/** What a merchant staff account may see (D-053). */
enum MerchantPermission: string
{
    case Products = 'products';
    case Orders = 'orders';
    case OrderStatus = 'order_status';
    case Reports = 'reports';
    case Store = 'store';
}
