<?php

namespace App\Livewire\Merchant;

use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Models\Governorate;
use App\Orders\ShippingRates;
use App\Support\Currency;
use App\Support\Digits;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The merchant's own shipping prices, by governorate and weight (docs/14-egypt.md, part 5.1, D-511).
 * Only governorates the store has open are listed; one without a price of its own uses the store's.
 * No price goes above the super admin's limit (D-512).
 */
class Shipping extends Component
{
    use MerchantScreen;

    #[Locked]
    public ?int $editing = null;

    public string $shipping_fee = '';

    public string $extra_kg_fee = '';

    public string $delivery_days = '';

    public bool $is_active = true;

    public function edit(int $id): void
    {
        $merchant = $this->user('store')->merchant;
        $g = $this->governorate($id);
        $from = $merchant->shippingRates()->where('governorate_id', $g->id)->first() ?? $g;
        $this->editing = $g->id;
        $this->shipping_fee = Money::fromStored($from->shipping_fee);
        $this->extra_kg_fee = Money::fromStored($from->extra_kg_fee);
        $this->delivery_days = (string) $from->delivery_days;
        $this->is_active = $from->is_active;
        $this->resetErrorBag();
    }

    public function cancel(): void
    {
        $this->editing = null;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        $merchant = $this->user('store')->merchant;
        if (! $this->editing) {
            return;
        }
        $g = $this->governorate($this->editing);
        $this->shipping_fee = trim(Digits::western($this->shipping_fee));
        $this->extra_kg_fee = trim(Digits::western($this->extra_kg_fee));
        $this->delivery_days = trim($this->delivery_days);
        $this->validate([
            'shipping_fee' => $this->amount(ShippingRates::MAX_FEE),
            'extra_kg_fee' => $this->amount(ShippingRates::MAX_EXTRA_KG),
            'delivery_days' => ['nullable', 'string', 'max:50'],
            'is_active' => ['boolean'],
        ], [], [
            'shipping_fee' => __('admin.shipping.fee'),
            'extra_kg_fee' => __('admin.shipping.extra'),
            'delivery_days' => __('admin.shipping.days'),
        ]);

        $merchant->shippingRates()->updateOrCreate(['governorate_id' => $g->id], [
            'shipping_fee' => Money::toStored($this->shipping_fee),
            'extra_kg_fee' => Money::toStored($this->extra_kg_fee),
            'delivery_days' => $this->delivery_days === '' ? null : $this->delivery_days,
            'is_active' => $this->is_active,
        ]);
        $this->editing = null;
        $this->dispatch('toast', message: __('admin.saved'));
    }

    /** Back to the store's price for this governorate. */
    public function useStore(int $id): void
    {
        $this->user('store')->merchant->shippingRates()->where('governorate_id', $id)->delete();
        $this->cancel();
        $this->dispatch('toast', message: __('admin.saved'));
    }

    private function governorate(int $id): Governorate
    {
        return Governorate::query()->open()->findOrFail($id);
    }

    /** @return list<mixed> An amount in the currency, at most the super admin's limit. */
    private function amount(string $limitKey): array
    {
        return ['required', 'regex:/^\d{1,9}(\.\d{1,'.Currency::decimals().'})?$/', function (string $attribute, mixed $value, \Closure $fail) use ($limitKey) {
            $limit = ShippingRates::limit($limitKey);
            if ($limit !== null && preg_match('/^\d{1,9}(\.\d+)?$/', (string) $value) && Money::toMinor((string) $value) > $limit) {
                $fail(__('merchant.shipping.over', ['amount' => Money::format($limit).' '.Currency::symbol()]));
            }
        }];
    }

    public function render(): View
    {
        $own = $this->user('store')->merchant->shippingRates()->get()->keyBy('governorate_id');
        $limits = array_filter([
            'max_fee' => ShippingRates::limit(ShippingRates::MAX_FEE),
            'max_extra' => ShippingRates::limit(ShippingRates::MAX_EXTRA_KG),
        ], fn (?int $limit) => $limit !== null);

        return view('livewire.merchant.shipping', [
            'baseKg' => ShippingRates::baseKg(),
            'limits' => array_map(fn (int $limit) => Money::format($limit).' '.Currency::symbol(), $limits),
            // What the buyer is charged now, the limit applied.
            'rows' => Governorate::forCheckout()->map(fn (Governorate $g) => [
                'id' => $g->id, 'name' => $g->name,
                'rate' => $own->has($g->id) ? ShippingRates::own($own[$g->id]) : ShippingRates::store($g),
            ])->all(),
        ]);
    }
}
