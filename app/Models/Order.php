<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The buyer's order (docs/03-database.md, table 15). Orders are never deleted (D-065). */
class Order extends Model
{
    protected $fillable = [
        'number', 'name', 'phone', 'city', 'area', 'address', 'note', 'payment_method',
        'currency', 'subtotal', 'shipping_total', 'tax_total', 'total',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'payment_method' => PaymentMethod::class,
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

    public function merchantOrders(): HasMany
    {
        return $this->hasMany(MerchantOrder::class);
    }
}
