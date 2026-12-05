<?php

namespace App\Models;

use App\Enums\CommissionType;
use App\Support\Amount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An order line; name, variant, SKU, price, tax and commission are copied at order time (D-064). */
class OrderItem extends Model
{
    protected $fillable = [
        'product_id', 'product_variant_id', 'product_name', 'variant_name', 'sku', 'unit_price', 'qty',
        'tax_rate', 'tax_amount', 'commission_type', 'commission_value', 'commission_amount', 'line_total',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:3',
            'qty' => 'integer',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:3',
            'commission_type' => CommissionType::class,
            'commission_value' => 'decimal:3',
            'commission_amount' => 'decimal:3',
            'line_total' => 'decimal:3',
        ];
    }

    /** The line as the buyer saw it: price with tax (D-130). */
    public function unitShown(): string
    {
        return Amount::stored(intdiv(Amount::milli($this->line_total), max(1, $this->qty)));
    }

    public function merchantOrder(): BelongsTo
    {
        return $this->belongsTo(MerchantOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id')->withTrashed();
    }
}
