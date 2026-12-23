<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Enums\MerchantPermission;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Livewire\Concerns\DateRange;
use App\Models\Merchant;
use App\Models\MerchantPayout;
use App\Notifications\Inbox;
use App\Payments\Payouts;
use App\Support\Amount;
use App\Support\Currency;
use App\Support\Digits;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * One merchant's statement, and the money moved to or from it, written by hand
 * (D-149, D-151, docs/07-payments-shipping.md, part 10), or an adjustment with its reason
 * (D-496, docs/15-pre-launch.md, part 42). A wrong movement is deleted after a confirm,
 * and both are logged.
 */
class PayoutShow extends Component
{
    use AdminScreen;
    use DateRange;

    public const NEEDS = 'money';

    public Merchant $merchant;

    public bool $adding = false;

    public string $direction = MerchantPayout::TO_MERCHANT;

    public string $amount = '';

    public string $paid_on = '';

    public string $reference = '';

    public string $note = '';

    public function mount(Merchant $merchant): void
    {
        abort_if($merchant->is_owner, 404);
        $this->merchant = $merchant;
        $this->mountRange();
    }

    public function add(): void
    {
        $this->resetErrorBag();
        $balance = Amount::milli(Payouts::statement($this->merchant)['balance']);
        // The usual next step: pay what is owed, or collect what the merchant owes.
        $this->direction = $balance < 0 ? MerchantPayout::FROM_MERCHANT : MerchantPayout::TO_MERCHANT;
        $this->amount = $balance === 0 ? '' : Money::fromStored(Amount::stored(abs($balance)));
        $this->paid_on = now()->display()->format('Y-m-d');
        [$this->reference, $this->note] = ['', ''];
        $this->adding = true;
    }

    public function closeAdd(): void
    {
        $this->adding = false;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        $this->amount = trim(Digits::western($this->amount));
        [$this->reference, $this->note] = [trim($this->reference), trim($this->note)];
        $adjustment = MerchantPayout::isAdjustment($this->direction);
        $this->validate([
            'direction' => ['required', Rule::in(MerchantPayout::DIRECTIONS)],
            'amount' => ['required', 'regex:/^\d{1,9}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0+)?$/'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now()->display()->format('Y-m-d')],
            'reference' => ['nullable', 'string', 'max:100'],
            // An adjustment moves no money, so its reason is what explains it (D-497).
            'note' => [$adjustment ? 'required' : 'nullable', 'string', 'max:255'],
        ], [], [
            'direction' => __('admin.payouts.direction'),
            'amount' => __('admin.payouts.amount'),
            'paid_on' => __('admin.payouts.paid_on'),
            'reference' => __('admin.payouts.reference'),
            'note' => __($adjustment ? 'admin.payouts.reason' : 'admin.payouts.note'),
        ]);

        $payout = DB::transaction(function () {
            $payout = new MerchantPayout([
                'direction' => $this->direction,
                'amount' => Amount::stored(Amount::milli($this->amount)),
                'paid_on' => $this->paid_on,
                'reference' => $this->reference ?: null,
                'note' => $this->note ?: null,
            ]);
            $payout->merchant()->associate($this->merchant);
            $payout->admin()->associate(Auth::guard('admin')->user());
            $payout->save();
            $changes = [__('admin.payouts.directions.'.$payout->direction) => [null, Money::fromStored($payout->amount)]];
            if (MerchantPayout::isAdjustment($payout->direction)) {
                $changes[__('admin.payouts.reason')] = [null, $payout->note];
            }
            Audit::record('payout.created', $this->merchant, $changes, $payout->reference);

            return $payout;
        });

        // The merchant's accounts with the payouts page see it (docs/15-pre-launch.md, part 9.2).
        app(Inbox::class)->merchant(
            $this->merchant,
            'notifications.merchant.'.match ($payout->direction) {
                MerchantPayout::TO_MERCHANT => 'payout_to',
                MerchantPayout::FROM_MERCHANT => 'payout_from',
                default => 'payout_'.$payout->direction,
            },
            ['amount' => Money::fromStored($payout->amount).' '.Currency::symbol()],
            route('merchant.payouts', absolute: false),
            MerchantPermission::Reports->value,
        );
        $this->adding = false;
        $this->dispatch('toast', message: __('admin.saved'));
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id) {
            $payout = MerchantPayout::query()->where('merchant_id', $this->merchant->id)->whereKey($id)->lockForUpdate()->firstOrFail();
            Audit::record('payout.deleted', $this->merchant, [
                __('admin.payouts.directions.'.$payout->direction) => [Money::fromStored($payout->amount).' — '.$payout->paid_on->format('Y-m-d'), null],
            ], $payout->reference);
            $payout->delete();
        });
        $this->dispatch('toast', message: __('admin.payouts.deleted'));
    }

    public function render(): View
    {
        $range = $this->range();

        return view('livewire.admin.payout-show', [
            'total' => Payouts::statement($this->merchant),
            'statement' => $range ? Payouts::statement($this->merchant, ...$range) : null,
        ]);
    }
}
