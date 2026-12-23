<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AdminScreen;
use App\Payments\Payouts as Balances;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** Every merchant with what the store owes it, or it owes the store (docs/07-payments-shipping.md, part 10). */
class Payouts extends Component
{
    use AdminScreen;

    public const NEEDS = 'money';

    public function render(): View
    {
        return view('livewire.admin.payouts', ['rows' => Balances::summary()]);
    }
}
