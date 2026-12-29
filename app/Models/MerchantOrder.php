<?php

namespace App\Models;

use App\Enums\MerchantOrderStatus;
use App\Support\Amount;
use App\Support\Language;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One merchant's part of an order, shipped by that merchant (D-034). The buyer sees it
 * as "shipment 1", "shipment 2" without the merchant's name (D-126).
 * Status changes go through App\Orders\Transitions only (docs/06-orders.md, part 3).
 */
class MerchantOrder extends Model
{
    protected $fillable = ['subtotal', 'shipping_fee', 'shipping_tax', 'shipping_waived', 'shipping_weight', 'shipping_fee_to', 'tax_total', 'commission_total', 'total'];

    /** Who keeps the shipping fee, saved with each shipment when ordered (D-232). */
    public const SHIPPING_TO_MERCHANT = 'merchant';

    public const SHIPPING_TO_STORE = 'store';

    protected $attributes = ['status' => 'new', 'discount' => '0.000', 'shipping_waived' => '0.000', 'deposit' => '0.000'];

    protected function casts(): array
    {
        return [
            'status' => MerchantOrderStatus::class,
            'confirmed_at' => 'datetime',
            'ready_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'buyer_told_shipped_at' => 'datetime',
            'buyer_told_delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'returned_at' => 'datetime',
            'subtotal' => 'decimal:3',
            'shipping_fee' => 'decimal:3',
            'shipping_tax' => 'decimal:3',
            'tax_total' => 'decimal:3',
            'commission_total' => 'decimal:3',
            'total' => 'decimal:3',
            'discount' => 'decimal:3',
            'deposit' => 'decimal:3',
            'shipping_waived' => 'decimal:3',
            'shipping_weight' => 'decimal:3',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class)->withTrashed();
    }

    /** The reason is saved in Arabic; the one the store writes itself has an English copy (docs/15-pre-launch.md, part 54). */
    public function shownCancelReason(): ?string
    {
        return $this->cancel_reason === __('orders.unreachable_reason', locale: Language::ARABIC) ? __('orders.unreachable_reason') : $this->cancel_reason;
    }

    /**
     * Shipments merchants see: not those of card orders waiting for payment or cancelled before it
     * (docs/07-payments-shipping.md, part 14), and only once the store confirmed the order with the
     * buyer (docs/15-pre-launch.md, part 20.5, D-412). One cancelled before that they never saw.
     */
    public function scopeShownToMerchant(Builder $query): void
    {
        $query->whereNotNull('confirmed_at')->whereHas('order', fn (Builder $q) => $q->shownToMerchants());
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /** What the merchant keeps: the sub-order total less the commission (docs/06-orders.md, part 4). */
    public function net(): string
    {
        return Amount::sub(Amount::sub($this->total, $this->commission_total), $this->storeShipping());
    }

    /**
     * What is collected from the buyer: the total less the coupon's share, which the store pays (docs/15-pre-launch.md, part 21.3),
     * and less a special request's deposit, paid before (part 58.9, D-555).
     */
    public function due(): string
    {
        return Amount::sub(Amount::sub((string) $this->total, (string) ($this->discount ?? '0.000')), (string) ($this->deposit ?? '0.000'));
    }

    /** True for the order of a special request: part of it was paid before (docs/15-pre-launch.md, part 58.9, D-555). */
    public function hasDeposit(): bool
    {
        return Amount::milli((string) ($this->deposit ?? '0.000')) > 0;
    }

    public function hasDiscount(): bool
    {
        return Amount::milli((string) ($this->discount ?? '0.000')) > 0;
    }

    /** True when the buyer did not pay this shipment's shipping (docs/15-pre-launch.md, part 23.3). */
    public function shipsFree(): bool
    {
        return Amount::milli((string) ($this->shipping_waived ?? '0.000')) > 0;
    }

    /** The store pays the merchant the free shipping: only when the merchant keeps the shipping fee (D-419). */
    public function freeShippingOwed(): bool
    {
        return $this->shipsFree() && $this->shipping_fee_to === self::SHIPPING_TO_MERCHANT;
    }

    /** The shipping the store keeps, tax included: all of it when the super admin chose the store (D-232), else zero. */
    public function storeShipping(): string
    {
        return $this->shipping_fee_to === self::SHIPPING_TO_STORE ? $this->shippingShown() : '0.000';
    }

    /** Shipping as the buyer sees it, tax included (D-137). */
    public function shippingShown(): string
    {
        return Amount::add($this->shipping_fee, $this->shipping_tax);
    }

    /** Products before tax plus their tax, without shipping. */
    public function itemsTotal(): string
    {
        return Amount::sub($this->total, $this->shippingShown());
    }
}
