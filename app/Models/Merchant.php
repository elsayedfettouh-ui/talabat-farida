<?php

namespace App\Models;

use App\Enums\MerchantStatus;
use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A merchant store (docs/03-database.md, table 2). The owner's own store is
 * the one row with is_owner: its products skip review and carry no commission (D-052, D-074).
 */
class Merchant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'trade_name', 'contact_name', 'phone', 'email', 'cr_number', 'iban',
        'vat_number', 'city', 'logo_path', 'tax_enabled',
    ];

    protected $attributes = ['status' => 'pending', 'tax_enabled' => false, 'is_owner' => false];

    protected function casts(): array
    {
        return [
            'status' => MerchantStatus::class,
            'approved_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'terms_version' => 'integer',
            'tax_enabled' => 'boolean',
            'is_owner' => 'boolean',
            // AES-256 with APP_KEY (docs/15-pre-launch.md, part 36, D-481).
            'iban' => 'encrypted',
        ];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(MerchantDocument::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(MerchantUser::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(MerchantChangeRequest::class);
    }

    /** The one data change waiting for the super admin, if any (D-116). */
    public function pendingChange(): HasOne
    {
        return $this->hasOne(MerchantChangeRequest::class)->where('status', ReviewStatus::Pending);
    }

    /** Its own shipping prices; a governorate without one uses the store's (docs/14-egypt.md, part 5.1, D-511). */
    public function shippingRates(): HasMany
    {
        return $this->hasMany(MerchantShippingRate::class);
    }

    /** Money moved to and from this merchant (D-149). */
    public function payouts(): HasMany
    {
        return $this->hasMany(MerchantPayout::class);
    }

    public function merchantOrders(): HasMany
    {
        return $this->hasMany(MerchantOrder::class);
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('status', MerchantStatus::Approved);
    }
}
