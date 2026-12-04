<?php

namespace App\Orders;

use App\Support\Money;
use Illuminate\Support\Carbon;

/**
 * A placed order. Names and prices are copied at order time, so later catalog
 * changes never change an order (docs/05-storefront.md, part 6).
 */
final class Order
{
    public const PAYMENTS = ['cod', 'card', 'bank'];

    /**
     * @param  array{name: string, phone: string, city: string, area: string, address: string, note: string}  $customer
     * @param  list<array{sku: string, name: string, price: string, art: ?string, qty: int}>  $lines
     */
    public function __construct(
        public readonly string $no,
        public readonly string $date,
        public readonly string $status,
        public readonly string $pay,
        public readonly array $customer,
        public readonly array $lines,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self($data['no'], $data['date'], $data['status'], $data['pay'], $data['customer'], $data['lines']);
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /** @param  array{price: string, qty: int}  $line */
    public static function lineTotal(array $line): string
    {
        return Money::format(Money::toMinor($line['price']) * $line['qty']);
    }

    public function total(): string
    {
        return Money::format(array_sum(array_map(
            fn (array $line) => Money::toMinor($line['price']) * $line['qty'],
            $this->lines,
        )));
    }

    public const STEPS = ['new', 'shipped', 'delivered'];

    /** Order date as in the approved prototype, e.g. "2026/11/28". */
    public function dateText(): string
    {
        return Carbon::parse($this->date)->format('Y/m/d');
    }

    /**
     * Tracking steps with their dates, or null when not reached yet.
     * Preview dates: shipped 2 days and delivered 4 days after the order.
     * The real source of these dates is decided with the backend (D-014).
     *
     * @return array<string, ?string>
     */
    public function steps(): array
    {
        $reached = array_search($this->status, self::STEPS, true);
        $date = Carbon::parse($this->date);

        return [
            'new' => $date->format('Y/m/d'),
            'shipped' => $reached >= 1 ? $date->copy()->addDays(2)->format('Y/m/d') : null,
            'delivered' => $reached >= 2 ? $date->copy()->addDays(4)->format('Y/m/d') : null,
        ];
    }

    public function address(): string
    {
        return implode('، ', [$this->customer['city'], $this->customer['area'], $this->customer['address']]);
    }
}
