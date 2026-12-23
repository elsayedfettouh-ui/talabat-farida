<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AdminScreen;
use App\Livewire\Concerns\DateRange;
use App\Models\Merchant;
use App\Reports\Tables;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** The sales reports by merchant, by day or month, and by product (docs/16-reports.md, part 2). */
class SalesReport extends Component
{
    use AdminScreen;
    use DateRange;

    public const NEEDS = 'money';

    #[Url(except: 'merchants')]
    public string $view = 'merchants';

    #[Url(except: 'day')]
    public string $by = 'day';

    /** One store, in the "period" and "products" views; empty for all. */
    #[Url(except: '')]
    public string $merchant = '';

    public function mount(): void
    {
        $this->mountRange();
    }

    public function render(): View
    {
        $view = in_array($this->view, Tables::VIEWS, true) ? $this->view : 'merchants';
        $by = $this->by === 'month' ? 'month' : 'day';
        $merchantId = $view !== 'merchants' && ctype_digit($this->merchant) ? (int) $this->merchant : null;
        $range = $this->range();

        return view('livewire.admin.sales-report', [
            'table' => $range ? Tables::sales($view, $by, ...[...$range, $merchantId, false]) : null,
            'current' => $view,
            'merchants' => Merchant::withTrashed()->orderByDesc('is_owner')->orderBy('trade_name')->get(['id', 'trade_name']),
            'export' => route('admin.reports.export', ['view' => $view, 'by' => $by, 'merchant' => $merchantId, 'from' => $this->from, 'to' => $this->to]),
        ]);
    }
}
