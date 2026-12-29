<?php

namespace App\Models;

use App\Enums\MerchantOrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Support\Amount;
use App\Support\Language;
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
    protected $attributes = ['discount_total' => '0.000'];

    protected $fillable = [
        'number', 'name', 'phone', 'email', 'city', 'area', 'address', 'note', 'payment_method', 'payment_status', 'payment_expires_at',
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
            'discount_total' => 'decimal:3',
        ];
    }

    /** The coupon used, if any; coupon_code keeps the code as it was (docs/15-pre-launch.md, part 21.3). */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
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

    /** The special request it was made from, if any (docs/15-pre-launch.md, part 58.9, D-555). */
    public function specialRequest(): HasOne
    {
        return $this->hasOne(SpecialRequest::class);
    }

    /** Its deposit, paid before the order was made: stored form, "0.000" for every other order. */
    public function deposit(): string
    {
        return Amount::add('0', ...$this->merchantOrders->map(fn (MerchantOrder $m) => (string) $m->deposit)->all());
    }

    public function hasDeposit(): bool
    {
        return Amount::milli($this->deposit()) > 0;
    }

    /** Orders merchants see: not orders waiting for an online payment (docs/07-payments-shipping.md, part 5). */
    public function scopeShownToMerchants(Builder $query): void
    {
        $query->whereIn('payment_status', PaymentStatus::shownValues());
    }

    /** The buyer's orders: placed while signed in, or as a guest with the same Google email (docs/14-egypt.md, part 2). */
    public function scopeOfCustomer(Builder $query, Customer $customer): void
    {
        $query->where(function (Builder $q) use ($customer) {
            $q->where('customer_id', $customer->id);
            if ($customer->email) {
                $q->orWhere('email', mb_strtolower($customer->email));
            }
        });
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

    /** The buyer may cancel while nothing is packed (D-124, D-535); with a deposit the store does it, as it may keep a fee (D-554). */
    public function cancellableByBuyer(): bool
    {
        return $this->merchantOrders->isNotEmpty() && ! $this->hasDeposit()
            && $this->merchantOrders->every(fn (MerchantOrder $m) => in_array($m->status, MerchantOrderStatus::BUYER_CANCELS, true));
    }

    /** What the buyer pays now: cancelled and returned shipments are left out. */
    public function liveTotal(): string
    {
        // Each live shipment less its share of the coupon (part 21.3).
        return Amount::add('0', ...$this->merchantOrders
            ->reject(fn (MerchantOrder $m) => in_array($m->status, [MerchantOrderStatus::Cancelled, MerchantOrderStatus::Returned], true))
            ->map(fn (MerchantOrder $m) => $m->due())->all());
    }

    /** Shipping as the buyer saw it, tax included (D-137). */
    public function shippingShown(): string
    {
        return Amount::add('0', ...$this->merchantOrders->map(fn (MerchantOrder $m) => $m->shippingShown())->all());
    }

    /** True when the order shipped free (docs/15-pre-launch.md, part 23.5). */
    public function shipsFree(): bool
    {
        return $this->merchantOrders->contains(fn (MerchantOrder $m) => $m->shipsFree());
    }

    /** Products with their tax, without shipping, before the coupon. */
    public function itemsShown(): string
    {
        return Amount::sub(Amount::add($this->total, (string) $this->discount_total), $this->shippingShown());
    }

    public function address(): string
    {
        return Language::join([Language::place($this->city), $this->area, $this->address]);
    }
}
