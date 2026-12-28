<?php

namespace App\Models;

use App\Enums\CommissionType;
use App\Support\Amount;
use App\Support\Language;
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

    /** The product's name now in English on an English page, else the name kept with the order (docs/15-pre-launch.md, part 54). */
    public function shownName(): string
    {
        return (Language::english() ? $this->product?->name_en : null) ?: $this->product_name;
    }

    public function shownVariant(): ?string
    {
        return Language::english() && $this->product ? $this->product->shownLabel($this->variant_name) : $this->variant_name;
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
