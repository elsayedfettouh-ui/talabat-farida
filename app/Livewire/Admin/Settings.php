<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Admin\Commission;
use App\Admin\OwnerStore;
use App\Enums\CommissionType;
use App\Enums\ReviewStatus;
use App\Models\Merchant;
use App\Models\ProductRevision;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Support\Currency;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Store settings (docs/08-admin.md, part 2.12): currency (D-096), tax rate (D-072),
 * default commission (D-099), and the owner store's shipping fee and tax (D-095).
 */
class Settings extends Component
{
    public string $currency = '';

    public string $tax_rate = '';

    public string $commission_type = '';

    public string $commission_value = '';

    public string $shipping_fee = '';

    public bool $tax_enabled = false;

    public string $vat_number = '';

    public function mount(): void
    {
        $this->fill($this->current());
    }

    /** Values as the form shows them. */
    private function current(): array
    {
        $owner = OwnerStore::get();
        [$type, $value] = Commission::defaults();

        return [
            'currency' => Currency::code(),
            'tax_rate' => (string) Setting::read('tax_rate', '0.00'),
            'commission_type' => $type,
            'commission_value' => $value,
            'shipping_fee' => Money::fromStored($owner->shipping_fee),
            'tax_enabled' => $owner->tax_enabled,
            'vat_number' => (string) $owner->vat_number,
        ];
    }

    public function save(): void
    {
        $this->vat_number = trim($this->vat_number);
        $decimals = isset(Currency::LIST[$this->currency]) ? Currency::decimals($this->currency) : 2;
        $rules = [
            'currency' => ['required', Rule::in(array_keys(Currency::LIST))],
            'tax_rate' => ['required', 'regex:/^\d{1,3}(\.\d{1,2})?$/', 'numeric', 'max:100'],
            'commission_type' => ['nullable', 'in:percent,fixed'],
            // Up to three decimals; whether they fit the currency is checked below.
            'shipping_fee' => ['required', 'regex:/^\d{1,9}(\.\d{1,3})?$/'],
            'tax_enabled' => ['boolean'],
            'vat_number' => [Rule::requiredIf($this->tax_enabled), 'nullable', 'regex:/^\d{15}$/'],
        ];
        if ($this->commission_type !== '') {
            $rules['commission_value'] = Commission::rules($this->commission_type)['commission_value'];
        }
        $this->validate($rules, [], [
            'currency' => __('admin.settings.currency'),
            'tax_rate' => __('admin.settings.tax_rate'),
            'commission_type' => __('admin.commission_type'),
            'commission_value' => __('admin.commission_value'),
            'shipping_fee' => __('admin.settings.owner_shipping'),
            'vat_number' => __('admin.settings.owner_vat'),
        ]);

        // A two-decimal currency cannot show amounts saved with a third decimal (D-110).
        if ($decimals < 3 && ($count = $this->productsNotFitting($decimals)) > 0) {
            $this->addError('currency', trans_choice('admin.settings.currency_blocked', $count, ['count' => $count]));

            return;
        }

        $before = $this->current();
        DB::transaction(function () use ($before) {
            Setting::write('currency', $this->currency);
            Setting::write('tax_rate', $this->rate($this->tax_rate));
            if ($this->commission_type === '') {
                Setting::write('default_commission_type', null);
                Setting::write('default_commission_value', null);
            } else {
                Setting::write('default_commission_type', $this->commission_type);
                Setting::write('default_commission_value', Money::toStored($this->commission_value));
            }

            $owner = OwnerStore::get();
            $owner->forceFill([
                'shipping_fee' => Money::toStored($this->shipping_fee),
                'tax_enabled' => $this->tax_enabled,
                'vat_number' => $this->vat_number === '' ? null : $this->vat_number,
            ])->save();

            $after = $this->current();
            $labels = [
                'currency' => __('admin.settings.currency'),
                'tax_rate' => __('admin.settings.tax_rate'),
                'commission_type' => __('admin.commission_type'),
                'commission_value' => __('admin.commission_value'),
                'shipping_fee' => __('admin.settings.owner_shipping'),
                'tax_enabled' => __('admin.settings.owner_tax'),
                'vat_number' => __('admin.settings.owner_vat'),
            ];
            $changes = [];
            foreach ($labels as $key => $label) {
                $old = is_bool($before[$key]) ? ($before[$key] ? 'نعم' : 'لا') : $before[$key];
                $new = is_bool($after[$key]) ? ($after[$key] ? 'نعم' : 'لا') : $after[$key];
                if ((string) $old !== (string) $new) {
                    $changes[$label] = [$old === '' ? null : $old, $new === '' ? null : $new];
                }
            }
            if ($changes) {
                Audit::record('settings.update', 'setting', $changes);
            }
        });

        $this->fill($this->current());
        $this->dispatch('toast', message: __('admin.saved'));
    }

    /** "15" to "15.00". */
    private function rate(string $value): string
    {
        [$whole, $part] = array_pad(explode('.', $value, 2), 2, '');

        return ((int) $whole).'.'.str_pad($part, 2, '0');
    }

    /** Products with a price or compare price that needs a third decimal. */
    private function productsNotFitting(int $decimals): int
    {
        $fits = fn ($price, $compare) => Money::fits($price, $decimals) && ($compare === null || Money::fits($compare, $decimals));
        $variants = ProductVariant::query()->get(['product_id', 'price', 'compare_at_price'])
            ->reject(fn ($v) => $fits($v->price, $v->compare_at_price))
            ->pluck('product_id');
        // Edits waiting for review count too, or they would be approved with a third decimal (docs/13-merchant.md, part 8).
        $edits = ProductRevision::query()->where('status', ReviewStatus::Pending)->get(['product_id', 'data'])
            ->reject(fn ($r) => collect($r->data['variants'] ?? [])->every(fn ($v) => $fits($v['price'], $v['compare_at_price'] ?? null)))
            ->pluck('product_id');
        $products = $variants->merge($edits)->unique()->count();
        $fees = Merchant::query()->where('is_owner', false)->get(['shipping_fee'])->filter(fn ($m) => ! Money::fits($m->shipping_fee, $decimals))->count();
        // The owner fee is checked as typed in this form, since it is saved with the currency.
        $owner = Money::fits(Money::toStored($this->shipping_fee), $decimals) ? 0 : 1;

        return $products + $fees + $owner;
    }

    public function render(): View
    {
        return view('livewire.admin.settings', [
            'currencies' => Currency::LIST,
            'types' => CommissionType::cases(),
        ]);
    }
}
