<?php

namespace App\Livewire\Merchant;

use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Reports\Tables;
use App\Stock\LowStock as Low;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** This store's published variants that ran out or are about to (D-277, docs/16-reports.md, part 2.4). */
class LowStock extends Component
{
    use MerchantScreen;

    public function render(): View
    {
        $user = $this->user('reports');

        return view('livewire.merchant.low-stock', [
            'table' => Tables::lowStock($user->merchant_id, true),
            'threshold' => Low::threshold(),
            'export' => route('merchant.low-stock.export'),
        ]);
    }
}
