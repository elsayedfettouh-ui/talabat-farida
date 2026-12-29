<?php

namespace App\Models;

use App\Enums\DepositMethod;
use App\Enums\SpecialRequestStatus;
use App\Support\Amount;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * What a buyer asked the store to bring from the Gulf (docs/15-pre-launch.md, part 58, D-545).
 * Written only by App\Orders\SpecialRequests and, for its money and its order, App\Orders\SpecialOrders.
 */
class SpecialRequest extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'new'];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'qty' => 'integer',
            'status' => SpecialRequestStatus::class,
            'dates' => 'array',
            'budget' => 'decimal:3',
            'price' => 'decimal:3',
            'deposit' => 'decimal:3',
            'deposit_percent' => 'integer',
            'free_delivery' => 'boolean',
            'deposit_paid' => 'decimal:3',
            'deposit_method' => DepositMethod::class,
            'deposit_paid_on' => 'date',
            'refund_terms' => 'array',
            'refund_percent' => 'integer',
            'refund_fee' => 'decimal:3',
            'refund_due' => 'decimal:3',
            'refunded_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** The store's product, when the request came from its page (docs/15-pre-launch.md, part 58.7). */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id')->withTrashed();
    }

    /** The order it became once it arrived (part 58.9, D-555). */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Between the deposit and the delivery: the store holds the buyer's money. */
    public function held(): bool
    {
        return in_array($this->status, SpecialRequestStatus::HELD, true);
    }

    /** What the buyer paid, stored form, or null before the deposit. A deposit from before its amount was written is the one asked for. */
    public function paid(): ?string
    {
        return $this->deposit_paid ?? ($this->held() || $this->status === SpecialRequestStatus::Delivered ? $this->deposit : null);
    }

    /** The Cairo day it was paid, Y-m-d; the day of the click when none was written. */
    public function paidOn(): string
    {
        return $this->deposit_paid_on?->toDateString() ?? ($this->reachedAt(SpecialRequestStatus::Deposit) ?? now())->display()->toDateString();
    }

    /** Cancelled, and the store has not sent the money back yet. */
    public function refundWaits(): bool
    {
        return $this->status === SpecialRequestStatus::Cancelled && $this->refunded_at === null && Amount::milli((string) ($this->refund_due ?? '0.000')) > 0;
    }

    /** What the buyer wrote, on one line, for lists and messages. */
    public function title(int $limit = 80): string
    {
        return Str::limit(Str::squish($this->item), $limit, '…');
    }

    /** When a state was reached, or null. */
    public function reachedAt(SpecialRequestStatus $status): ?CarbonInterface
    {
        if ($status === SpecialRequestStatus::New) {
            return $this->created_at;
        }
        $at = $this->dates[$status->value] ?? null;

        return $at ? Carbon::parse($at) : null;
    }

    /** What is left of the price after the deposit, stored form; the delivery comes on top, unless it is free. */
    public function rest(): ?string
    {
        return $this->price === null ? null : Amount::stored(Amount::milli($this->price) - Amount::milli((string) ($this->paid() ?? $this->deposit)));
    }
}
