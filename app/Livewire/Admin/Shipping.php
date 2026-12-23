<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Models\Governorate;
use App\Orders\ShippingRates;
use App\Support\Currency;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * Shipping by governorate (docs/14-egypt.md, part 5, D-218): the super admin sets each
 * governorate's price, delivery time and whether it is open. The 27 governorates come
 * with the migration; none is added or deleted here.
 */
class Shipping extends Component
{
    use AdminScreen;

    public const NEEDS = 'shop';

    public ?int $editing = null;

    public string $shipping_fee = '';

    /** Each kilogram above the first ones (docs/14-egypt.md, part 5.1, D-510). */
    public string $extra_kg_fee = '';

    public string $delivery_days = '';

    public bool $is_active = false;

    public function edit(int $id): void
    {
        $g = Governorate::query()->findOrFail($id);
        $this->editing = $g->id;
        $this->shipping_fee = Money::fromStored($g->shipping_fee);
        $this->extra_kg_fee = Money::fromStored($g->extra_kg_fee);
        $this->delivery_days = (string) $g->delivery_days;
        $this->is_active = $g->is_active;
        $this->resetErrorBag();
    }

    public function cancel(): void
    {
        $this->editing = null;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        if (! $this->editing) {
            return;
        }
        $this->delivery_days = trim($this->delivery_days);
        $decimals = Currency::decimals();
        $this->validate([
            'shipping_fee' => ['required', 'regex:/^\d{1,9}(\.\d{1,'.$decimals.'})?$/'],
            'extra_kg_fee' => ['required', 'regex:/^\d{1,9}(\.\d{1,'.$decimals.'})?$/'],
            'delivery_days' => ['nullable', 'string', 'max:50'],
            'is_active' => ['boolean'],
        ], [], [
            'shipping_fee' => __('admin.shipping.fee'),
            'extra_kg_fee' => __('admin.shipping.extra'),
            'delivery_days' => __('admin.shipping.days'),
        ]);

        $g = Governorate::query()->findOrFail($this->editing);
        $before = $this->row($g);
        DB::transaction(function () use ($g, $before) {
            $g->fill([
                'shipping_fee' => Money::toStored($this->shipping_fee),
                'extra_kg_fee' => Money::toStored($this->extra_kg_fee),
                'delivery_days' => $this->delivery_days === '' ? null : $this->delivery_days,
                'is_active' => $this->is_active,
            ])->save();
            $after = $this->row($g);
            $changes = [];
            foreach ($before as $label => $old) {
                if ($old !== $after[$label]) {
                    $changes[$label] = [$old === '' ? null : $old, $after[$label] === '' ? null : $after[$label]];
                }
            }
            if ($changes) {
                Audit::record('shipping.update', 'setting', $changes, $g->name);
            }
        });

        $this->editing = null;
        $this->dispatch('toast', message: __('admin.saved'));
    }

    /** @return array<string, string> The row as the log shows it. */
    private function row(Governorate $g): array
    {
        return [
            __('admin.shipping.fee') => Money::fromStored($g->shipping_fee),
            __('admin.shipping.extra') => Money::fromStored($g->extra_kg_fee),
            __('admin.shipping.days') => (string) $g->delivery_days,
            __('admin.shipping.open') => $g->is_active ? __('admin.yes') : __('admin.no'),
        ];
    }

    public function render(): View
    {
        return view('livewire.admin.shipping', [
            'baseKg' => ShippingRates::baseKg(),
            'governorates' => Governorate::query()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }
}
