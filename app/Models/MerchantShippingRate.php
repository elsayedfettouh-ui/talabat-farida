<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A merchant's own shipping price for one governorate (docs/14-egypt.md, part 5.1, D-511).
 * is_active false: the merchant does not deliver there.
 */
class MerchantShippingRate extends Model
{
    protected $fillable = ['governorate_id', 'shipping_fee', 'extra_kg_fee', 'delivery_days', 'is_active'];

    protected function casts(): array
    {
        return [
            'shipping_fee' => 'decimal:3',
            'extra_kg_fee' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }
}
