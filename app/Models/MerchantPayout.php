<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Money moved between the store owner and a merchant, written by the super admin
 * (D-149, D-151), or an adjustment (D-496). The amount is always positive; the direction says which way.
 */
class MerchantPayout extends Model
{
    // Deleting sends it to the trash (docs/15-pre-launch.md, part 33).
    use SoftDeletes;

    public const TO_MERCHANT = 'to_merchant';

    public const FROM_MERCHANT = 'from_merchant';

    /** An adjustment, no money moved: a debit on the merchant, or a credit to it, with its reason in the note (D-496). */
    public const ADJUST_DEBIT = 'adjust_debit';

    public const ADJUST_CREDIT = 'adjust_credit';

    public const DIRECTIONS = [self::TO_MERCHANT, self::FROM_MERCHANT, self::ADJUST_DEBIT, self::ADJUST_CREDIT];

    protected $fillable = ['direction', 'amount', 'paid_on', 'reference', 'note'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:3', 'paid_on' => 'date'];
    }

    public static function isAdjustment(string $direction): bool
    {
        return in_array($direction, [self::ADJUST_DEBIT, self::ADJUST_CREDIT], true);
    }

    /** Money sent to the merchant and a debit adjustment lower its balance; the other two raise it. */
    public function isDebit(): bool
    {
        return in_array($this->direction, [self::TO_MERCHANT, self::ADJUST_DEBIT], true);
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class)->withTrashed();
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class)->withTrashed();
    }
}
