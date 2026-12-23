<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A request to change the merchant's sensitive data (docs/13-merchant.md, part 5, D-116).
 *
 * data: only the changed fields, e.g. {"iban":"EG80...","tax_enabled":true,"vat_number":"123456789"}.
 * documents: the new files, e.g. [{"type":"iban","path":"merchant-documents/3/x.pdf","original_name":"iban.pdf","size":184320}].
 * Status, reason and reviewer are set by the review code only.
 */
class MerchantChangeRequest extends Model
{
    /** Fields a merchant may ask to change; the rest of its data changes at once. */
    public const FIELDS = ['trade_name', 'cr_number', 'iban', 'tax_enabled', 'vat_number'];

    protected $fillable = ['data', 'documents'];

    protected $attributes = ['status' => 'pending', 'documents' => '[]'];

    protected function casts(): array
    {
        return [
            // The whole request, IBAN included, AES-256 with APP_KEY (docs/15-pre-launch.md, part 36, D-481).
            'data' => 'encrypted:array',
            'documents' => 'array',
            'status' => ReviewStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function merchantUser(): BelongsTo
    {
        return $this->belongsTo(MerchantUser::class)->withTrashed();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by')->withTrashed();
    }

    /**
     * What the request changes, against the merchant's current data, for both panels:
     * e.g. ['label' => 'الآيبان', 'old' => 'EG38...', 'new' => 'EG80...'].
     *
     * @return list<array{label: string, old: ?string, new: ?string}>
     */
    public function rows(Merchant $merchant): array
    {
        $show = fn (string $field, $value) => match (true) {
            $field === 'tax_enabled' => __($value ? 'admin.merchants.tax_on' : 'admin.merchants.tax_off'),
            $value === null || $value === '' => null,
            default => (string) $value,
        };
        $labels = ['trade_name' => 'trade_name', 'cr_number' => 'cr_number', 'iban' => 'iban', 'tax_enabled' => 'tax', 'vat_number' => 'vat_number'];

        $rows = [];
        foreach (self::FIELDS as $field) {
            if (array_key_exists($field, $this->data)) {
                $rows[] = ['label' => __('admin.merchants.'.$labels[$field]), 'old' => $show($field, $merchant->{$field}), 'new' => $show($field, $this->data[$field])];
            }
        }
        $current = $merchant->documents->keyBy(fn ($d) => $d->type->value);
        foreach ($this->documents as $document) {
            $rows[] = [
                'label' => __('admin.documents.'.$document['type']),
                'old' => $current->get($document['type'])?->original_name,
                'new' => $document['original_name'],
            ];
        }

        return $rows;
    }

    /** One new file by its type, e.g. "iban". */
    public function document(string $type): ?array
    {
        return collect($this->documents)->firstWhere('type', $type);
    }
}
