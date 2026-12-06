<?php

namespace App\Livewire\Merchant;

use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Models\Merchant;
use App\Payments\Payouts as Balances;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** This merchant's own statement, read only, with the "reports" permission (docs/07-payments-shipping.md, part 10). */
class Payouts extends Component
{
    use MerchantScreen;

    public function render(): View
    {
        $user = $this->user('reports');

        return view('livewire.merchant.payouts', ['statement' => Balances::statement(Merchant::withTrashed()->findOrFail($user->merchant_id))]);
    }
}
