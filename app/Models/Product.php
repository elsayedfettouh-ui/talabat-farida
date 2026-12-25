<?php

namespace App\Models;

use App\Enums\CommissionType;
use App\Enums\MerchantStatus;
use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Stock\StockAlerts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * The approved product data the buyer sees (docs/03-database.md, table 9).
 * Edits to an approved product wait in product_revisions (D-057).
 * Status, review and commission fields are set by the super admin, so they are not fillable.
 */
class Product extends Model
{
    use SoftDeletes;

    protected $fillable = ['category_id', 'name', 'description', 'weight', 'length', 'width', 'height', 'has_variants'];

    protected $attributes = ['status' => 'pending', 'has_variants' => false];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:3',
            'length' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'has_variants' => 'boolean',
            'from_gulf' => 'boolean',
            'status' => ProductStatus::class,
            'approved_at' => 'datetime',
            'commission_type' => CommissionType::class,
            'commission_value' => 'decimal:3',
        ];
    }

    protected static function booted(): void
    {
        // Shown again after a stop: buyers may wait for it (docs/15-pre-launch.md, part 48).
        static::updated(function (Product $product) {
            if ($product->wasChanged('status') && $product->status === ProductStatus::Approved) {
                StockAlerts::shown($product);
            }
        });
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class)->orderBy('position');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ProductRevision::class);
    }

    /** The one edit waiting for review, if any. */
    public function pendingRevision(): HasOne
    {
        return $this->hasOne(ProductRevision::class)->where('status', ReviewStatus::Pending);
    }

    /** What the buyer may see: approved, from an approved merchant, in a category that still exists. */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', ProductStatus::Approved)
            ->whereHas('merchant', fn (Builder $q) => $q->where('status', MerchantStatus::Approved))
            ->whereHas('category');
    }
}
