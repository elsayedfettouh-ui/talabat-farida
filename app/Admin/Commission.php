<?php

namespace App\Admin;

use App\Enums\CommissionType;
use App\Models\Setting;
use App\Support\Currency;
use App\Support\Money;

/**
 * Commission set per product at approval (D-060): a percent of the price or a fixed
 * amount per piece, never on shipping (D-070). The value is stored with three decimals.
 */
final class Commission
{
    public function __construct(
        public readonly CommissionType $type,
        public readonly string $value,
    ) {}

    /** From the two form fields, e.g. ("percent", "10") or ("fixed", "5.5"). */
    public static function fromInput(string $type, string $value): self
    {
        return new self(CommissionType::from($type), Money::toStored($value));
    }

    public function label(): string
    {
        return self::text($this->type, $this->value);
    }

    /** Text for screens and the log, e.g. "10%" or "5.00 ج.م". */
    public static function text(?CommissionType $type, ?string $value): string
    {
        if (! $type || $value === null) {
            return '—';
        }

        return $type === CommissionType::Percent
            ? rtrim(rtrim($value, '0'), '.').'%'
            : Money::fromStored($value).' '.Currency::symbol();
    }

    /** Value as typed in the form: "10" for a percent, "5.00" for an amount. */
    public static function inputValue(CommissionType $type, string $value): string
    {
        return $type === CommissionType::Percent ? rtrim(rtrim($value, '0'), '.') : Money::fromStored($value);
    }

    /** The store-wide default that fills the field at approval (D-099): [type, value] or ['', '']. */
    public static function defaults(): array
    {
        $type = CommissionType::tryFrom((string) Setting::read('default_commission_type'));
        $value = Setting::read('default_commission_value');

        return $type && $value !== null ? [$type->value, self::inputValue($type, $value)] : ['', ''];
    }

    /** Validation rules for the two fields, shared by every screen that sets a commission. */
    public static function rules(string $type): array
    {
        return [
            'commission_type' => ['required', 'in:percent,fixed'],
            'commission_value' => $type === 'percent'
                ? ['required', 'regex:/^\d{1,3}(\.\d{1,2})?$/', 'numeric', 'max:100']
                : ['required', 'regex:/^\d{1,9}(\.\d{1,'.Currency::decimals().'})?$/'],
        ];
    }
}
