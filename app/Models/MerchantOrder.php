<?php

namespace App\Models;

use App\Enums\MerchantOrderStatus;
use App\Support\Amount;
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
    protected $fillable = ['subtotal', 'shipping_fee', 'shipping_tax', 'shipping_fee_to', 'tax_total', 'commission_total', 'total'];

    /** Who keeps the shipping fee, saved with each shipment when ordered (D-232). */
    public const SHIPPING_TO_MERCHANT = 'merchant';

    public const SHIPPING_TO_STORE = 'store';

    protected $attributes = ['status' => 'new'];

    protected function casts(): array
    {
        return [
            'status' => MerchantOrderStatus::class,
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

    /** Shipments merchants see: not those of card orders waiting for payment or cancelled before it (docs/07-payments-shipping.md, part 14). */
    public function scopeShownToMerchant(Builder $query): void
    {
        $query->whereHas('order', fn (Builder $q) => $q->shownToMerchants());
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
