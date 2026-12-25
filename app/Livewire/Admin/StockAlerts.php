<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Models\StockAlert;
use App\Stock\StockAlerts as Alerts;
use App\Support\WhatsApp;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Buyers waiting for a product that ran out (docs/15-pre-launch.md, part 48, D-533). The store writes to the
 * numbers on WhatsApp once the product is back; buyers with a Google account are told on their own.
 */
class StockAlerts extends Component
{
    use AdminScreen;
    use WithPagination;

    public const NEEDS = 'customers';

    /** Takes a number off the list: the buyer was told, or the store will not. The number is not written in the log. */
    public function done(int $id): void
    {
        $gone = DB::transaction(function () use ($id) {
            $row = StockAlert::query()->with('variant.product')->whereNotNull('phone')->whereKey($id)->lockForUpdate()->first();
            if (! $row) {
                return false;
            }
            $ready = StockAlert::query()->available()->whereKey($id)->exists();
            $product = $row->variant->product()->withTrashed()->first();
            $row->delete();
            Audit::record($ready ? 'stock_alert.done' : 'stock_alert.removed', $product);

            return true;
        });
        $this->dispatch('toast', message: __($gone ? 'alerts.admin.done_toast' : 'admin.stale'));
    }

    public function render(): View
    {
        $ready = StockAlert::query()->available()->pluck('id')->flip();
        // What can be answered now comes first, then product by product, the oldest first.
        $rows = StockAlert::query()
            ->with(['customer:id,email', 'variant.optionValue1', 'variant.optionValue2', 'variant.product' => fn ($q) => $q->withTrashed()])
            ->when($ready->isNotEmpty(), fn ($q) => $q->orderByRaw('case when id in ('.$ready->keys()->map(fn ($id) => (int) $id)->implode(',').') then 0 else 1 end'))
            ->orderBy('product_variant_id')->orderBy('id')->paginate(50);

        return view('livewire.admin.stock-alerts', [
            'rows' => $rows,
            'ready' => $ready,
            'phones' => StockAlert::query()->available()->whereNotNull('phone')->count(),
            'message' => fn (StockAlert $row) => WhatsApp::link($row->phone, __('alerts.whatsapp', ['name' => Alerts::name($row->variant)])."\n".Alerts::url($row->variant)),
        ]);
    }
}
