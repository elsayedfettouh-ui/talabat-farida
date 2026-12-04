<?php

namespace App\Enums;

/** Review state of a product or a product edit (D-032, D-057). */
enum ReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
