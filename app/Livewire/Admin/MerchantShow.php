<?php

namespace App\Livewire\Admin;

use App\Admin\MerchantReview;
use App\Admin\StaleState;
use App\Livewire\Admin\Concerns\AsksReason;
use App\Models\Merchant;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * One merchant: data and files to read only (D-098), and the buttons for its status
 * (docs/08-admin.md, part 2.3, D-097).
 */
class MerchantShow extends Component
{
    use AsksReason;

    public Merchant $merchant;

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
        return ['reject', 'suspend'];
    }

    private function run(callable $action, string $done): void
    {
        try {
            $action();
        } catch (StaleState $e) {
            $this->merchant->refresh();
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
            'users' => $this->merchant->users()->orderByDesc('is_primary')->orderBy('id')->get(),
            'products' => $this->merchant->products()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }
}
