<?php

namespace App\Enums;

/** States of a special request, one after the other (docs/15-pre-launch.md, part 58, D-548). */
enum SpecialRequestStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    // The buyer agreed to the price and paid the deposit: the store starts buying.
    case Deposit = 'deposit';
    case Bought = 'bought';
    case Arrived = 'arrived';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /** The steps on the buyer's page. */
    public const STEPS = [self::New, self::Contacted, self::Deposit, self::Bought, self::Arrived, self::Delivered];

    /** Between the deposit and the delivery: the store holds the buyer's money. */
    public const HELD = [self::Deposit, self::Bought, self::Arrived];

    public function label(): string
    {
        return __('special.status.'.$this->value);
    }

    /** Position on the way to the buyer; a cancelled one is off the way. */
    public function step(): ?int
    {
        $i = array_search($this, self::STEPS, true);

        return $i === false ? null : $i;
    }

    public function next(): ?self
    {
        return $this->step() === null ? null : (self::STEPS[$this->step() + 1] ?? null);
    }

    /** One step back, to fix a wrong click; a cancelled request opens again as new. */
    public function previous(): ?self
    {
        return $this === self::Cancelled ? self::New : (self::STEPS[$this->step() - 1] ?? null);
    }

    public function cancellable(): bool
    {
        return ! in_array($this, [self::Delivered, self::Cancelled], true);
    }

    /** The price can change until the buyer pays the deposit on it. */
    public function priceOpen(): bool
    {
        return in_array($this, [self::New, self::Contacted], true);
    }

    /** The colours the order badges already have. */
    public function colour(): string
    {
        return match ($this) {
            self::New, self::Contacted => 'new',
            self::Deposit, self::Bought, self::Arrived => 'shipped',
            self::Delivered => 'delivered',
            self::Cancelled => 'cancelled',
        };
    }
}
