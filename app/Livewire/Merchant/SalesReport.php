<?php

namespace App\Livewire\Merchant;

use App\Livewire\Concerns\DateRange;
use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Reports\Tables;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** The admin's sales reports for this store's shipments only (D-278, docs/16-reports.md, part 2). */
class SalesReport extends Component
{
    use DateRange;
    use MerchantScreen;

    #[Url(except: 'merchants')]
    public string $view = 'merchants';

    #[Url(except: 'day')]
    public string $by = 'day';

    public function mount(): void
    {
        $this->mountRange();
    }

    public function render(): View
    {
        $user = $this->user('reports');
        $view = in_array($this->view, Tables::VIEWS, true) ? $this->view : 'merchants';
        $by = $this->by === 'month' ? 'month' : 'day';
        $range = $this->range();

        return view('livewire.merchant.sales-report', [
            'table' => $range ? Tables::sales($view, $by, ...[...$range, $user->merchant_id, true]) : null,
            'current' => $view,
            'export' => route('merchant.reports.export', ['view' => $view, 'by' => $by, 'from' => $this->from, 'to' => $this->to]),
        ]);
    }
}
