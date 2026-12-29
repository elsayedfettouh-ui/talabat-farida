<?php

namespace App\Models;

use App\Enums\SpecialRequestStatus;
use App\Support\Amount;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * What a buyer asked the store to bring from the Gulf (docs/15-pre-launch.md, part 58, D-545).
 * Written only by App\Orders\SpecialRequests.
 */
class SpecialRequest extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'new'];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'qty' => 'integer',
            'status' => SpecialRequestStatus::class,
            'dates' => 'array',
            'budget' => 'decimal:3',
            'price' => 'decimal:3',
            'deposit' => 'decimal:3',
            'deposit_percent' => 'integer',
            'free_delivery' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** The store's product, when the request came from its page (docs/15-pre-launch.md, part 58.7). */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id')->withTrashed();
    }

    /** What the buyer wrote, on one line, for lists and messages. */
    public function title(int $limit = 80): string
    {
        return Str::limit(Str::squish($this->item), $limit, '…');
    }

    /** When a state was reached, or null. */
    public function reachedAt(SpecialRequestStatus $status): ?CarbonInterface
    {
        if ($status === SpecialRequestStatus::New) {
            return $this->created_at;
        }
        $at = $this->dates[$status->value] ?? null;

        return $at ? Carbon::parse($at) : null;
    }

    /** What is left of the price after the deposit, stored form; the delivery comes on top, unless it is free. */
    public function rest(): ?string
    {
        return $this->price === null ? null : Amount::stored(Amount::milli($this->price) - Amount::milli((string) $this->deposit));
    }
}
