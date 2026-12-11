<?php

namespace App\Enums;

/**
 * State of a product (docs/08-admin.md, part 4). Suspended is set by the super admin (D-101).
 * Draft is an owner product made from an Excel sheet, without images; it shows in the store once
 * saved with images from the form (docs/15-pre-launch.md, part 11.5, D-264).
 */
enum ProductStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';
    case Draft = 'draft';
}
