<?php

namespace App\Livewire\Admin;

use App\Admin\MerchantChanges;
use App\Admin\MerchantReview;
use App\Admin\StaleState;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Livewire\Admin\Concerns\AsksReason;
use App\Models\Merchant;
use App\Models\MerchantChangeRequest;
use App\Models\MerchantShippingRate;
use App\Orders\ShippingRates;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One merchant: data and files to read only (D-098), and the buttons for its status
 * (docs/08-admin.md, part 2.3, D-097).
 */
class MerchantShow extends Component
{
    use AdminScreen;
    use AsksReason;

    public const NEEDS = 'review';

    public Merchant $merchant;

    /** The data change request as the page showed it: id and last update (docs/13-merchant.md, part 4). */
    #[Locked]
    public ?int $changeId = null;

    #[Locked]
    public ?string $changeAt = null;

    public function mount(): void
    {
        $this->seeChange();
    }

    private function seeChange(): void
    {
        $change = $this->merchant->pendingChange()->first();
        $this->changeId = $change?->id;
        $this->changeAt = $change?->updated_at?->toDateTimeString();
    }

    public function approveChange(): void
    {
        $this->run(fn () => MerchantChanges::approve($this->seenChange()), 'admin.changes.approved');
        $this->merchant->refresh();
        $this->seeChange();
    }

    public function rejectChange(): void
    {
        $reason = $this->validReason();
        $this->run(fn () => MerchantChanges::reject($this->seenChange(), $reason), 'admin.changes.rejected');
        $this->seeChange();
    }

    private function seenChange(): MerchantChangeRequest
    {
        $change = $this->changeId ? MerchantChangeRequest::query()->where('merchant_id', $this->merchant->id)->find($this->changeId) : null;
        if (! $change) {
            throw new StaleState(__('admin.changes.stale'));
        }

        return $change->setAttribute('updated_at', $this->changeAt);
    }

    public function approve(): void
    {
        $this->run(fn () => MerchantReview::approve($this->merchant), 'admin.merchants.approved');
    }

    public function reject(): void
    {
        $reason = $this->validReason();
        $this->run(fn () => MerchantReview::reject($this->merchant, $reason), 'admin.merchants.rejected');
    }

    public function suspend(): void
    {
        $reason = $this->validReason();
        $this->run(fn () => MerchantReview::suspend($this->merchant, $reason), 'admin.merchants.suspended');
    }

    public function reactivate(): void
    {
        $this->run(fn () => MerchantReview::reactivate($this->merchant), 'admin.merchants.reactivated');
    }

    protected function reasonActions(): array
    {
        return ['reject', 'suspend', 'rejectChange'];
    }

    private function run(callable $action, string $done): void
    {
        try {
            $action();
        } catch (StaleState $e) {
            $this->merchant->refresh();
            $this->seeChange();
            $this->addError('state', $e->getMessage());

            return;
        }
        $this->cancel();
        $this->dispatch('toast', message: __($done));
    }

    public function render(): View
    {
        return view('livewire.admin.merchant-show', [
            'documents' => $this->merchant->documents()->orderBy('id')->get(),
            'change' => $this->changeId ? MerchantChangeRequest::query()->find($this->changeId) : null,
            'users' => $this->merchant->users()->orderByDesc('is_primary')->orderBy('id')->get(),
            // The merchant's own shipping prices, as the buyer is charged (docs/14-egypt.md, part 5.1, D-511).
            'rates' => $this->merchant->shippingRates()->with('governorate')->get()
                ->filter(fn (MerchantShippingRate $r) => $r->governorate->is_active)->sortBy('governorate.sort_order')
                ->map(fn (MerchantShippingRate $r) => ['name' => $r->governorate->name, 'rate' => ShippingRates::own($r)])->values()->all(),
            'products' => $this->merchant->products()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }
}
