<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A buyer's request to return a delivered shipment (docs/15-pre-launch.md, part 29). */
class ReturnRequest extends Model
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    /** The reasons the buyer picks from (D-459). */
    public const REASONS = ['damaged', 'not_as_described', 'wrong_choice', 'changed_mind', 'other'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['items' => 'array', 'decided_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(MerchantOrder::class, 'merchant_order_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class)->withTrashed();
    }

    public function reasonLabel(): string
    {
        return __('returns.reasons.'.$this->reason);
    }
}
