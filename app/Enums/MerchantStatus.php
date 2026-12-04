<?php

namespace App\Enums;

/** Merchant review state (docs/03-database.md, table 2). */
enum MerchantStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';
}
