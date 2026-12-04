<?php

namespace App\Models;

use App\Enums\MerchantOrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One merchant's part of an order, shipped by that merchant (D-034). */
class MerchantOrder extends Model
{
    protected $fillable = ['subtotal', 'shipping_fee', 'tax_total', 'commission_total', 'total'];

    protected $attributes = ['status' => 'new'];

    protected function casts(): array
    {
        return [
            'status' => MerchantOrderStatus::class,
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'subtotal' => 'decimal:3',
            'shipping_fee' => 'decimal:3',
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

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
