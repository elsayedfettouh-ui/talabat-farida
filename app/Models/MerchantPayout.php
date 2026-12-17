<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Money moved between the store owner and a merchant, written by the super admin
 * (D-149, D-151). The amount is always positive; the direction says which way.
 */
class MerchantPayout extends Model
{
    // Deleting sends it to the trash (docs/15-pre-launch.md, part 33).
    use SoftDeletes;

    public const TO_MERCHANT = 'to_merchant';

    public const FROM_MERCHANT = 'from_merchant';

    protected $fillable = ['direction', 'amount', 'paid_on', 'reference', 'note'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:3', 'paid_on' => 'date'];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class)->withTrashed();
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
