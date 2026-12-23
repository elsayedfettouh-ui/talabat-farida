<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Enums\CouponType;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Models\Coupon;
use App\Orders\Coupons as CouponRules;
use App\Support\Currency;
use App\Support\Digits;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Discount coupons (docs/15-pre-launch.md, part 21.6): the list with each one's uses and state, and one
 * form to add or edit. A used coupon keeps its code and cannot be deleted; pausing stops it at once.
 * Days and times are Cairo's, stored in UTC.
 */
class Coupons extends Component
{
    use AdminScreen;

    public const NEEDS = 'shop';

    #[Locked]
    public ?int $editing = null;

    public string $code = '';

    public string $type = 'percent';

    public string $value = '';

    public string $min_order = '';

    public string $starts_at = '';

    public string $ends_at = '';

    public string $max_uses = '';

    public bool $once_per_phone = true;

    public function mount(): void
    {
        $this->startNew();
    }

    public function startNew(): void
    {
        $this->editing = null;
        $this->code = $this->value = $this->min_order = $this->ends_at = $this->max_uses = '';
        $this->type = CouponType::Percent->value;
        $this->starts_at = now()->display()->format('Y-m-d\TH:i');
        $this->once_per_phone = true;
        $this->resetErrorBag();
    }

    public function edit(int $id): void
    {
        $coupon = Coupon::query()->findOrFail($id);
        $this->editing = $coupon->id;
        $this->code = $coupon->code;
        $this->type = $coupon->type->value;
        $this->value = $this->typed((string) $coupon->value, $coupon->type);
        $this->min_order = $coupon->min_order === null ? '' : Money::fromStored((string) $coupon->min_order);
        $this->starts_at = $coupon->starts_at->display()->format('Y-m-d\TH:i');
        $this->ends_at = $coupon->ends_at?->display()->format('Y-m-d\TH:i') ?? '';
        $this->max_uses = $coupon->max_uses === null ? '' : (string) $coupon->max_uses;
        $this->once_per_phone = $coupon->once_per_phone;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        foreach (['code', 'value', 'min_order', 'max_uses'] as $field) {
            $this->{$field} = trim(Digits::western($this->{$field}));
        }
        $this->code = CouponRules::normalize($this->code);
        $current = $this->editing ? Coupon::query()->findOrFail($this->editing) : null;
        $locked = $current && $current->orders()->exists();

        $this->validate([
            // The code stays once an order used it (part 21.6).
            'code' => $locked ? [Rule::in([$current->code])] : ['required', 'regex:'.Coupon::CODE, Rule::unique('coupons', 'code')->ignore($this->editing)],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['required', 'regex:/^\d{1,9}(\.\d{1,'.Currency::decimals().'})?$/', 'numeric', ...($this->type === CouponType::Percent->value ? ['min:1', 'max:100'] : ['gt:0'])],
            'min_order' => ['nullable', 'regex:/^\d{1,9}(\.\d{1,'.Currency::decimals().'})?$/'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ], [
            'code.in' => __('admin.coupons.code_locked'),
            'code.regex' => __('admin.coupons.code_hint'),
            // The code of a coupon in the trash stays taken (docs/15-pre-launch.md, part 33).
            'code.unique' => Coupon::onlyTrashed()->where('code', $this->code)->exists() ? __('trash.code_in_trash') : __('validation.unique', ['attribute' => __('admin.coupons.code')]),
        ], [
            'code' => __('admin.coupons.code'),
            'type' => __('admin.coupons.type'),
            'value' => __('admin.coupons.value'),
            'min_order' => __('admin.coupons.min_order'),
            'starts_at' => __('admin.coupons.starts_at'),
            'ends_at' => __('admin.coupons.ends_at'),
            'max_uses' => __('admin.coupons.max_uses'),
        ]);

        $values = [
            'code' => $this->code,
            'type' => $this->type,
            'value' => Money::toStored($this->value),
            'min_order' => $this->min_order === '' ? null : Money::toStored($this->min_order),
            'starts_at' => $this->cairo($this->starts_at),
            'ends_at' => $this->ends_at === '' ? null : $this->cairo($this->ends_at),
            'max_uses' => $this->max_uses === '' ? null : (int) $this->max_uses,
            'once_per_phone' => $this->once_per_phone,
        ];

        DB::transaction(function () use ($values) {
            if ($this->editing) {
                $coupon = Coupon::query()->lockForUpdate()->findOrFail($this->editing);
                $before = $this->described($coupon);
                $coupon->update($values);
                $changes = [];
                foreach ($this->described($coupon->fresh()) as $label => $now) {
                    if ($before[$label] !== $now) {
                        $changes[$label] = [$before[$label], $now];
                    }
                }
                if ($changes) {
                    Audit::record('coupon.update', $coupon, $changes);
                }
            } else {
                $coupon = Coupon::query()->create($values + ['is_active' => true]);
                Audit::record('coupon.create', $coupon, array_map(fn ($v) => [null, $v], array_filter($this->described($coupon), fn ($v) => $v !== null)));
            }
        });

        $this->startNew();
        $this->dispatch('toast', message: __('admin.saved'));
    }

    /** Pause or start again; a paused coupon refuses new orders at once. */
    public function toggle(int $id): void
    {
        DB::transaction(function () use ($id) {
            $coupon = Coupon::query()->lockForUpdate()->findOrFail($id);
            $coupon->update(['is_active' => ! $coupon->is_active]);
            Audit::record($coupon->is_active ? 'coupon.resume' : 'coupon.pause', $coupon);
        });
    }

    /** Only a coupon no order used; a used one stays for its orders and the reports. */
    public function delete(int $id): void
    {
        $this->resetErrorBag();
        DB::transaction(function () use ($id) {
            $coupon = Coupon::query()->lockForUpdate()->findOrFail($id);
            if ($coupon->orders()->exists()) {
                $this->addError('delete', __('admin.coupons.used_cannot_delete', ['code' => $coupon->code]));

                return;
            }
            $coupon->delete();
            Audit::record('coupon.delete', $coupon, [__('admin.coupons.code') => [$coupon->code, null]]);
            $this->dispatch('toast', message: __('admin.coupons.deleted'));
        });
        if ($this->editing === $id) {
            $this->startNew();
        }
    }

    public function render(): View
    {
        $coupons = Coupon::query()->withCount('usingOrders')->orderByDesc('id')->get();

        return view('livewire.admin.coupons', ['coupons' => $coupons, 'types' => CouponType::cases()]);
    }

    /** The coupon as the log shows it: label => text. @return array<string, ?string> */
    private function described(Coupon $c): array
    {
        return [
            __('admin.coupons.code') => $c->code,
            __('admin.coupons.discount') => $c->shown(),
            __('admin.coupons.min_order') => $c->min_order === null ? null : Money::fromStored((string) $c->min_order),
            __('admin.coupons.starts_at') => $c->starts_at->display()->format('Y-m-d H:i'),
            __('admin.coupons.ends_at') => $c->ends_at?->display()->format('Y-m-d H:i'),
            __('admin.coupons.max_uses') => $c->max_uses === null ? null : (string) $c->max_uses,
            __('admin.coupons.once_per_phone') => __($c->once_per_phone ? 'admin.yes' : 'admin.no'),
        ];
    }

    /** "10.000" as typed back: "10" for a percent, "50.00" for an amount. */
    private function typed(string $stored, CouponType $type): string
    {
        return $type === CouponType::Percent ? rtrim(rtrim($stored, '0'), '.') : Money::fromStored($stored);
    }

    private function cairo(string $local): Carbon
    {
        return Carbon::createFromFormat('Y-m-d\TH:i', $local, config('app.display_timezone'))->utc();
    }
}
