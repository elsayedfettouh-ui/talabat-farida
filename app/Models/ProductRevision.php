<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A full copy of an edited product waiting for review (D-057). The approved
 * product stays on sale until the edit is approved.
 */
class ProductRevision extends Model
{
    protected $fillable = ['data'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'status' => ReviewStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function merchantUser(): BelongsTo
    {
        return $this->belongsTo(MerchantUser::class)->withTrashed();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by')->withTrashed();
    }
}
