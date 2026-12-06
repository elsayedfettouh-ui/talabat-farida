<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Money sent back to the buyer's card (D-143). No admin means it was automatic. */
class Refund extends Model
{
    public const PENDING = 'pending';

    public const SUCCEEDED = 'succeeded';

    public const FAILED = 'failed';

    protected $fillable = ['amount', 'reason', 'status', 'error'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:3'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function merchantOrder(): BelongsTo
    {
        return $this->belongsTo(MerchantOrder::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
