<?php

namespace App\Enums;

/** State of a product (docs/08-admin.md, part 4). Suspended is set by the super admin (D-101). */
enum ProductStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';
}
