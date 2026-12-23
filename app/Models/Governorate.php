<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * An Egyptian governorate with the store's shipping price, charged once per merchant in an order
 * (docs/14-egypt.md, part 5, D-218, D-226). A merchant may set its own (MerchantShippingRate), and
 * every price is read through ShippingRates. Only open ones show at checkout.
 */
class Governorate extends Model
{
    protected $fillable = ['name', 'shipping_fee', 'extra_kg_fee', 'delivery_days', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'shipping_fee' => 'decimal:3',
            'extra_kg_fee' => 'decimal:3',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeOpen(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** @return Collection<int, self> Open governorates in their list order. */
    public static function forCheckout(): Collection
    {
        return self::query()->open()->get();
    }

    /** An open governorate by its name, as the checkout form sends it. */
    public static function openNamed(string $name): ?self
    {
        return self::query()->open()->where('name', $name)->first();
    }
}
