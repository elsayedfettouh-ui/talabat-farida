<?php

namespace App\Enums;

/**
 * What a staff account of the super admin panel may open (docs/08-admin.md, part 6.1, D-509).
 * The super admin opens everything; staff accounts, settings, the log, the trash and erasing
 * a buyer's data are the super admin's only.
 */
enum AdminPermission: string
{
    /** Orders and return requests. */
    case Orders = 'orders';

    /** The store's own products, categories, their stock and the Excel sheets. */
    case Store = 'store';

    /** Merchants, their products, their stock requests and buyers' ratings. */
    case Review = 'review';

    /** Reports, merchants' balances and commissions. */
    case Money = 'money';

    case Customers = 'customers';

    /** Shipping prices, coupons and the store's texts. */
    case Shop = 'shop';
}
