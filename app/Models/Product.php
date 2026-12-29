<?php

namespace App\Models;

use App\Enums\CommissionType;
use App\Enums\MerchantStatus;
use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Stock\StockAlerts;
use App\Support\Language;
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
            'on_request' => 'boolean',
            'market_price' => 'decimal:3',
            'status' => ProductStatus::class,
            'approved_at' => 'datetime',
            'commission_type' => CommissionType::class,
            'commission_value' => 'decimal:3',
            'options_en' => 'array',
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

    /** On an English page the English text, or the Arabic one until it is written (docs/15-pre-launch.md, part 54, D-540). */
    public function shownName(): string
    {
        return (Language::english() ? $this->name_en : null) ?: $this->name;
    }

    public function shownDescription(): string
    {
        return (Language::english() ? $this->description_en : null) ?: $this->description;
    }

    /** An option's name or value: "اللون" is "Color" when the product has an English word for it. */
    public function shownOption(string $text): string
    {
        return (Language::english() ? ($this->options_en[$text] ?? null) : null) ?: $text;
    }

    /** A variant's label, "أحمر / كبير", part by part. */
    public function shownLabel(?string $label): ?string
    {
        return $label === null ? null : implode(' / ', array_map($this->shownOption(...), explode(' / ', $label)));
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
