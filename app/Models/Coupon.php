<?php

namespace App\Models;

use App\Enums\CouponType;
use App\Enums\MerchantOrderStatus;
use App\Support\Currency;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A discount code the store pays for (docs/15-pre-launch.md, part 21.2; D-394 to D-400).
 * Uses are counted from the orders on it that were not cancelled whole (D-414), with no counter kept.
 */
class Coupon extends Model
{
    // Deleting sends it to the trash (docs/15-pre-launch.md, part 33).
    use SoftDeletes;

    /** Letters, digits and dashes, stored in capitals. */
    public const CODE = '/^[A-Z0-9-]{3,30}$/';

    public const STATUSES = ['active', 'scheduled', 'ended', 'used_up', 'paused'];

    protected $fillable = ['code', 'type', 'value', 'min_order', 'starts_at', 'ends_at', 'max_uses', 'once_per_phone', 'is_active'];

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'value' => 'decimal:3',
            'min_order' => 'decimal:3',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'max_uses' => 'integer',
            'once_per_phone' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Orders on the coupon that still count: at least one shipment not cancelled (D-414). */
    public function usingOrders(): HasMany
    {
        return $this->orders()->whereHas('merchantOrders', fn (Builder $q) => $q->where('status', '!=', MerchantOrderStatus::Cancelled->value));
    }

    public function uses(): int
    {
        return $this->usingOrders()->count();
    }

    /** "active", "scheduled", "ended", "used_up" or "paused", for the admin list. */
    public function status(?int $uses = null): string
    {
        return match (true) {
            ! $this->is_active => 'paused',
            $this->starts_at->isFuture() => 'scheduled',
            $this->ends_at !== null && $this->ends_at->isPast() => 'ended',
            $this->max_uses !== null && ($uses ?? $this->uses()) >= $this->max_uses => 'used_up',
            default => 'active',
        };
    }

    /** "10%" or "50.00 ج.م". */
    public function shown(): string
    {
        return $this->type === CouponType::Percent
            ? rtrim(rtrim((string) $this->value, '0'), '.').'%'
            : Money::fromStored((string) $this->value).' '.Currency::symbol();
    }
}
