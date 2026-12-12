<?php

namespace App\Livewire\Merchant;

use App\Livewire\Concerns\DateRange;
use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Models\Merchant;
use App\Payments\Payouts as Balances;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** This merchant's own statement as a ledger, read only, with the "reports" permission (docs/16-reports.md, part 4). */
class Payouts extends Component
{
    use DateRange;
    use MerchantScreen;

    public function mount(): void
    {
        $this->mountRange();
    }

    public function render(): View
    {
        $user = $this->user('reports');

        $merchant = Merchant::withTrashed()->findOrFail($user->merchant_id);
        $range = $this->range();

        return view('livewire.merchant.payouts', [
            'total' => Balances::statement($merchant),
            'statement' => $range ? Balances::statement($merchant, ...$range) : null,
        ]);
    }
}
