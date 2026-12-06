<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One card payment at the gateway (docs/07-payments-shipping.md, part 15). No card number is kept. */
class Payment extends Model
{
    protected $fillable = ['gateway', 'gateway_id', 'method', 'card_brand', 'card_last4', 'amount', 'currency', 'status', 'message'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:3'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class)->orderBy('id');
    }
}
