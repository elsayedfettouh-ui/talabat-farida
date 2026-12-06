<?php

namespace App\Models;

use App\Enums\MerchantOrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Support\Amount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * The buyer's order (docs/03-database.md, table 15). Orders are never deleted (D-065).
 * Created by App\Orders\PlaceOrder only (docs/06-orders.md, part 5).
 */
class Order extends Model
{
    protected $fillable = [
        'number', 'name', 'phone', 'city', 'area', 'address', 'note', 'payment_method', 'payment_status', 'payment_expires_at',
        'currency', 'subtotal', 'shipping_total', 'tax_total', 'total',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'payment_expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'subtotal' => 'decimal:3',
            'shipping_total' => 'decimal:3',
            'tax_total' => 'decimal:3',
            'total' => 'decimal:3',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /** Shipments in the order they were made: "shipment 1", "shipment 2" (D-126). */
    public function merchantOrders(): HasMany
    {
        return $this->hasMany(MerchantOrder::class)->orderBy('id');
    }

    /** Card payments tried for this order, oldest first. */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('id');
    }

    /** The payment that went through, if any. */
    public function paidPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->where('status', 'paid')->latestOfMany();
    }

    /** Orders merchants see: not card orders waiting for payment or cancelled before it (docs/07-payments-shipping.md, part 5). */
    public function scopeShownToMerchants(Builder $query): void
    {
        $query->whereIn('payment_status', PaymentStatus::shownValues());
    }

    /** A card order still waiting for its payment, within its 30 minutes (D-142). */
    public function awaitingPayment(): bool
    {
        return $this->payment_status === PaymentStatus::Pending && (bool) $this->payment_expires_at?->isFuture();
    }

    /** The buyer's orders: placed while signed in, or as a guest with the same phone (D-135). */
    public function scopeOfCustomer(Builder $query, Customer $customer): void
    {
        $query->where(fn (Builder $q) => $q->where('customer_id', $customer->id)->orWhere('phone', $customer->phone));
    }

    /**
     * The order's state for lists, not stored (docs/06-orders.md, part 3): cancelled when every
     * shipment is, returned when the rest are returned, otherwise the slowest shipment.
     */
    public function status(): MerchantOrderStatus
    {
        $all = $this->merchantOrders->pluck('status');
        $live = $all->reject(fn ($s) => $s === MerchantOrderStatus::Cancelled);
        if ($live->isEmpty()) {
            return MerchantOrderStatus::Cancelled;
        }
        $onTheWay = $live->reject(fn ($s) => $s === MerchantOrderStatus::Returned);
        if ($onTheWay->isEmpty()) {
            return MerchantOrderStatus::Returned;
        }

        return $onTheWay->sortBy(fn ($s) => $s->step())->first();
    }

    /** The buyer may cancel while nothing has shipped (D-124). */
    public function cancellableByBuyer(): bool
    {
        return $this->merchantOrders->isNotEmpty()
            && $this->merchantOrders->every(fn (MerchantOrder $m) => $m->status === MerchantOrderStatus::New);
    }

    /** What the buyer pays now: cancelled and returned shipments are left out. */
    public function liveTotal(): string
    {
        return Amount::add('0', ...$this->merchantOrders
            ->reject(fn (MerchantOrder $m) => in_array($m->status, [MerchantOrderStatus::Cancelled, MerchantOrderStatus::Returned], true))
            ->map(fn (MerchantOrder $m) => $m->total)->all());
    }

    /** Shipping as the buyer saw it, tax included (D-137). */
    public function shippingShown(): string
    {
        return Amount::add('0', ...$this->merchantOrders->map(fn (MerchantOrder $m) => $m->shippingShown())->all());
    }

    /** Products with their tax, without shipping. */
    public function itemsShown(): string
    {
        return Amount::sub($this->total, $this->shippingShown());
    }

    public function address(): string
    {
        return implode('، ', [$this->city, $this->area, $this->address]);
    }
}
