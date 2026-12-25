<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A buyer waiting for a variant that ran out (docs/15-pre-launch.md, part 48, D-533).
 * The row is deleted once the buyer is told, so a phone number is not kept longer than needed.
 */
class StockAlert extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id')->withTrashed();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** Waiting for something the buyer can order now: in stock, and shown in the store. */
    public function scopeAvailable(Builder $query): void
    {
        $query->whereHas('variant', fn (Builder $v) => $v->whereNull('deleted_at')->where('qty', '>', 0)
            ->whereHas('product', fn (Builder $p) => $p->visible()));
    }
}
