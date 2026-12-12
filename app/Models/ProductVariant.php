<?php

namespace App\Models;

use App\Stock\Stock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A sellable variant with its own SKU, price and stock (D-059). A product
 * without options has one hidden variant (D-075). Prices are before tax (D-061).
 */
class ProductVariant extends Model
{
    use SoftDeletes;

    protected $fillable = ['sku', 'option_value1_id', 'option_value2_id', 'price', 'compare_at_price', 'qty'];

    protected static function booted(): void
    {
        // Its quantity is the opening line of its item card (docs/16-reports.md, part 5.2).
        static::created(fn (ProductVariant $variant) => Stock::opening($variant));
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    protected function casts(): array
    {
        return [
            'price' => 'decimal:3',
            'compare_at_price' => 'decimal:3',
            'qty' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function optionValue1(): BelongsTo
    {
        return $this->belongsTo(ProductOptionValue::class, 'option_value1_id');
    }

    public function optionValue2(): BelongsTo
    {
        return $this->belongsTo(ProductOptionValue::class, 'option_value2_id');
    }

    /** Name shown in the cart and copied to the order line, like "أحمر / كبير". Null for a hidden variant. */
    public function label(): ?string
    {
        $parts = array_filter([$this->optionValue1?->value, $this->optionValue2?->value]);

        return $parts ? implode(' / ', $parts) : null;
    }
}
