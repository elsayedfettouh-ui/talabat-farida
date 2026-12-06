<?php

namespace App\Enums;

/** The order's payment state (docs/07-payments-shipping.md, part 5). */
enum PaymentStatus: string
{
    case OnDelivery = 'on_delivery';
    case Pending = 'pending';
    case Paid = 'paid';
    case Void = 'void';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';

    /** States whose orders merchants see: everything but unpaid card orders. */
    public const SHOWN = [self::OnDelivery, self::Paid, self::PartiallyRefunded, self::Refunded];

    /** States where card money came in, so cancels and returns are refunded. */
    public const PAID = [self::Paid, self::PartiallyRefunded, self::Refunded];

    public function label(): string
    {
        return __('payments.status.'.$this->value);
    }

    public function shownToMerchants(): bool
    {
        return in_array($this, self::SHOWN, true);
    }

    public function isPaid(): bool
    {
        return in_array($this, self::PAID, true);
    }

    /** @return list<string> */
    public static function shownValues(): array
    {
        return array_map(fn (self $s) => $s->value, self::SHOWN);
    }
}
