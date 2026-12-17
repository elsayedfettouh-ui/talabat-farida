<?php

namespace App\Orders;

use RuntimeException;

/** The coupon cannot be used now; the message is the one the buyer sees (docs/15-pre-launch.md, part 21.5). */
final class CouponRefused extends RuntimeException {}
