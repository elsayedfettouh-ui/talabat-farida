<?php

namespace App\Livewire\Admin;

use App\Orders\SalesReport as Report;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Sales by merchant between two Saudi days, the current month by default (docs/06-orders.md, part 9). */
class SalesReport extends Component
{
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
        [$from, $to] = [Report::day($this->from), Report::day($this->to)];
        $bad = ! $from || ! $to || $from->greaterThan($to);

        return view('livewire.admin.sales-report', [
            'bad' => $bad,
            'report' => $bad ? ['rows' => [], 'sum' => null] : Report::build($from, $to),
        ]);
    }
}
