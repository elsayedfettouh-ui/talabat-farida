<?php

namespace App\Livewire\Admin;

use App\Admin\OwnerStore;
use App\Http\Middleware\AdminCan;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Models\Merchant;
use App\Reports\Tables;
use App\Stock\LowStock as Low;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Published variants that ran out or are about to, every store or one (docs/16-reports.md, part 2.4). */
class LowStock extends Component
{
    use AdminScreen;

    public const NEEDS = 'store';

    #[Url(except: '')]
    public string $merchant = '';

    /** An account that does not review merchants sees the store's own items only (docs/08-admin.md, part 6.1, D-509). */
    public static function scope(?int $merchantId): ?int
    {
        return AdminCan::may('review') ? $merchantId : OwnerStore::get()->id;
    }

    public function render(): View
    {
        $merchantId = self::scope(ctype_digit($this->merchant) ? (int) $this->merchant : null);

        return view('livewire.admin.low-stock', [
            'table' => Tables::lowStock($merchantId, false),
            'threshold' => Low::threshold(),
            'merchants' => AdminCan::may('review') ? Merchant::query()->orderByDesc('is_owner')->orderBy('trade_name')->get(['id', 'trade_name']) : null,
            'export' => route('admin.low-stock.export', ['merchant' => $merchantId]),
        ]);
    }
}
