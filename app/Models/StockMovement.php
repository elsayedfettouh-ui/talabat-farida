<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of a variant's item card (docs/16-reports.md, part 5.1). Written only by App\Stock\Stock;
 * qty is signed (+ in, − out) and balance is the quantity after it.
 */
class StockMovement extends Model
{
    public const OPENING = 'opening';

    public const IN = 'in';

    public const OUT = 'out';

    public const SALE = 'sale';

    public const CANCEL = 'cancel';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty' => 'integer', 'balance' => 'integer'];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id')->withTrashed();
    }

    public function merchantOrder(): BelongsTo
    {
        return $this->belongsTo(MerchantOrder::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class)->withTrashed();
    }

    public function merchantUser(): BelongsTo
    {
        return $this->belongsTo(MerchantUser::class);
    }
}
