<?php

namespace App\Livewire\Merchant;

use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Orders\SalesReport as Report;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** The admin's sales report for this merchant's shipments only, in one row (docs/06-orders.md, part 10). */
class SalesReport extends Component
{
    use MerchantScreen;

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public function mount(): void
    {
        [$first, $today] = Report::defaultRange();
        $this->from = Report::day($this->from) ? $this->from : $first;
        $this->to = Report::day($this->to) ? $this->to : $today;
    }

    public function render(): View
    {
        $user = $this->user('reports');
        [$from, $to] = [Report::day($this->from), Report::day($this->to)];
        $bad = ! $from || ! $to || $from->greaterThan($to);

        return view('livewire.merchant.sales-report', [
            'bad' => $bad,
            'report' => $bad ? ['rows' => [], 'sum' => null] : Report::build($from, $to, $user->merchant_id),
        ]);
    }
}
