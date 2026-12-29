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

    /**
     * What a special request brought is not returned for a change of mind (docs/15-pre-launch.md, part 58.9, D-556).
     *
     * @return list<string>
     */
    public static function reasons(MerchantOrder $part): array
    {
        return array_values(array_filter(self::REASONS, fn (string $r) => $r !== 'changed_mind' || ! $part->hasDeposit()));
    }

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
