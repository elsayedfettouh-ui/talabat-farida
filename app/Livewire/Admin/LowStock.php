<?php

namespace App\Livewire\Admin;

use App\Models\Merchant;
use App\Reports\Tables;
use App\Stock\LowStock as Low;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Published variants that ran out or are about to, every store or one (docs/16-reports.md, part 2.4). */
class LowStock extends Component
{
    #[Url(except: '')]
    public string $merchant = '';

    public function render(): View
    {
        $merchantId = ctype_digit($this->merchant) ? (int) $this->merchant : null;

        return view('livewire.admin.low-stock', [
            'table' => Tables::lowStock($merchantId, false),
            'threshold' => Low::threshold(),
            'merchants' => Merchant::query()->orderByDesc('is_owner')->orderBy('trade_name')->get(['id', 'trade_name']),
            'export' => route('admin.low-stock.export', ['merchant' => $merchantId]),
        ]);
    }
}
