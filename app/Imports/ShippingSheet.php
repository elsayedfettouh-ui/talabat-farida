<?php

namespace App\Imports;

use App\Admin\Audit;
use App\Models\Governorate;
use App\Support\Currency;
use App\Support\Money;

/**
 * Shipping by governorate (docs/15-pre-launch.md, part 11.4): updates only, since the 27
 * governorates are fixed (D-218). A governorate left out of the sheet keeps its values.
 */
final class ShippingSheet extends Sheet
{
    /** @var array<int, array{governorate: Governorate, values: array<string, mixed>}> */
    private array $plan = [];

    public function type(): string
    {
        return 'shipping';
    }

    public function keys(): array
    {
        return ['name', 'shipping_fee', 'delivery_days', 'is_active'];
    }

    public function lists(): array
    {
        return ['is_active' => [__('admin.yes'), __('admin.no')]];
    }

    public function current(): array
    {
        return Governorate::query()->orderBy('sort_order')->orderBy('id')->get()->map(fn (Governorate $g) => [
            'name' => $g->name,
            'shipping_fee' => Money::fromStored($g->shipping_fee),
            'delivery_days' => (string) $g->delivery_days,
            'is_active' => $g->is_active ? __('admin.yes') : __('admin.no'),
        ])->all();
    }

    public function check(array $rows): array
    {
        $this->errors = $this->plan = [];
        $governorates = Governorate::query()->get()->keyBy('name');
        $seen = [];
        $money = '/^\d{1,9}(\.\d{1,'.Currency::decimals().'})?$/';

        foreach ($rows as $r => $row) {
            $g = $governorates->get($row['name']);
            if (! $g) {
                $this->fail($r, 'name', $row['name'] === '' ? __('import.errors.required') : __('import.errors.governorate'));

                continue;
            }
            if (isset($seen[$g->id])) {
                $this->fail($r, 'name', __('import.errors.twice', ['row' => $seen[$g->id]]));

                continue;
            }
            $seen[$g->id] = $r;

            $fee = self::number($row['shipping_fee']);
            if ($fee === '') {
                $this->fail($r, 'shipping_fee', __('import.errors.required'));
            } elseif (! preg_match($money, $fee)) {
                $this->fail($r, 'shipping_fee', __('import.errors.amount', ['n' => Currency::decimals()]));
            }
            if (self::length($row['delivery_days']) > 50) {
                $this->fail($r, 'delivery_days', __('import.errors.max', ['max' => 50]));
            }
            $active = match ($row['is_active']) {
                __('admin.yes') => true,
                __('admin.no') => false,
                default => null,
            };
            if ($active === null) {
                $this->fail($r, 'is_active', __('import.errors.yes_no'));
            }

            $this->plan[$r] = ['governorate' => $g, 'values' => [
                'shipping_fee' => preg_match($money, $fee) ? Money::toStored($fee) : null,
                'delivery_days' => $row['delivery_days'] === '' ? null : $row['delivery_days'],
                'is_active' => $active,
            ]];
        }

        return $this->errors;
    }

    public function save(): array
    {
        $counts = ['created' => 0, 'updated' => 0, 'same' => 0];
        foreach ($this->plan as ['governorate' => $g, 'values' => $values]) {
            $before = self::row($g);
            $g->fill($values)->save();
            $after = self::row($g);
            $changes = [];
            foreach ($before as $label => $old) {
                if ($old !== $after[$label]) {
                    $changes[$label] = [$old === '' ? null : $old, $after[$label] === '' ? null : $after[$label]];
                }
            }
            if ($changes) {
                // Like a change from the shipping page (docs/14-egypt.md, part 5).
                Audit::record('shipping.update', 'setting', $changes, $g->name);
                $counts['updated']++;
            } else {
                $counts['same']++;
            }
        }

        return $counts;
    }

    /** @return array<string, string> */
    private static function row(Governorate $g): array
    {
        return [
            __('admin.shipping.fee') => Money::fromStored($g->shipping_fee),
            __('admin.shipping.days') => (string) $g->delivery_days,
            __('admin.shipping.open') => $g->is_active ? __('admin.yes') : __('admin.no'),
        ];
    }
}
