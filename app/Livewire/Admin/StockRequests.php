<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Enums\MerchantPermission;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Models\StockMovement;
use App\Models\StockRequest;
use App\Notifications\Inbox;
use App\Stock\Stock;
use App\Stock\StockShort;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The merchants' stock in and out, waiting for the super admin (D-287, docs/16-reports.md, part 5.5).
 * Approving writes the movement; a stock out larger than the quantity now is refused, and the request waits.
 */
class StockRequests extends Component
{
    use AdminScreen;
    use WithPagination;

    public const NEEDS = 'review';

    #[Url(except: StockRequest::PENDING)]
    public string $tab = StockRequest::PENDING;

    public ?int $rejecting = null;

    public string $reason = '';

    public function updatedTab(): void
    {
        $this->tab = in_array($this->tab, [StockRequest::PENDING, StockRequest::APPROVED, StockRequest::REJECTED], true) ? $this->tab : StockRequest::PENDING;
        $this->resetPage();
        $this->cancel();
    }

    public function approve(int $id): void
    {
        $this->cancel();
        try {
            $request = DB::transaction(function () use ($id) {
                $request = $this->pending($id);
                if (! $request) {
                    return null;
                }
                $variant = $request->variant;
                $before = (int) $variant->qty;
                $line = Stock::move($variant->id, $request->type, $request->type === StockMovement::OUT ? -$request->qty : $request->qty,
                    ['admin_id' => Auth::guard('admin')->id(), 'merchant_user_id' => $request->merchant_user_id], $request->reason);
                $request->forceFill([
                    'status' => StockRequest::APPROVED,
                    'admin_id' => Auth::guard('admin')->id(),
                    'decided_at' => now(),
                    'stock_movement_id' => $line->id,
                ])->save();
                Audit::record('stock.approve', $variant->product, [$variant->sku => [$before, $line->balance]], $request->reason);

                return $request;
            });
        } catch (StockShort $e) {
            $this->dispatch('toast', message: $e->getMessage());

            return;
        }
        if (! $request) {
            return;
        }
        $this->tell($request, 'stock_approved');
        $this->dispatch('toast', message: __('stock.requests.approved'));
    }

    public function startReject(int $id): void
    {
        $this->rejecting = $id;
        $this->reason = '';
        $this->resetErrorBag();
    }

    public function cancel(): void
    {
        $this->rejecting = null;
        $this->reason = '';
    }

    public function reject(): void
    {
        $this->reason = trim($this->reason);
        $this->validate(['reason' => ['required', 'string', 'min:5', 'max:255']], [], ['reason' => __('admin.reason')]);
        $request = DB::transaction(function () {
            $request = $this->pending((int) $this->rejecting);
            if (! $request) {
                return null;
            }
            $request->forceFill([
                'status' => StockRequest::REJECTED,
                'reject_reason' => $this->reason,
                'admin_id' => Auth::guard('admin')->id(),
                'decided_at' => now(),
            ])->save();
            Audit::record('stock.reject', $request->variant->product, [$request->variant->sku => [__('stock.types.'.$request->type).' '.$request->qty, null]], $this->reason);

            return $request;
        });
        $this->cancel();
        if ($request) {
            $this->tell($request, 'stock_rejected');
            $this->dispatch('toast', message: __('stock.requests.rejected'));
        }
    }

    /** The request, locked, if it still waits; otherwise a toast and null. */
    private function pending(int $id): ?StockRequest
    {
        $request = StockRequest::query()->with('variant.product.merchant')->whereKey($id)->lockForUpdate()->first();
        if (! $request || $request->status !== StockRequest::PENDING) {
            $this->dispatch('toast', message: __('stock.requests.stale'));

            return null;
        }

        return $request;
    }

    private function tell(StockRequest $request, string $event): void
    {
        app(Inbox::class)->merchant($request->variant->product->merchant, 'notifications.merchant.'.$event, ['sku' => $request->variant->sku],
            route('merchant.stock', $request->product_variant_id, absolute: false), MerchantPermission::Products->value);
    }

    public function render(): View
    {
        return view('livewire.admin.stock-requests', [
            'requests' => StockRequest::query()->where('status', $this->tab)
                ->with(['variant.product.merchant', 'variant.optionValue1', 'variant.optionValue2', 'merchantUser:id,name', 'admin:id,name'])
                ->orderBy($this->tab === StockRequest::PENDING ? 'id' : 'decided_at', $this->tab === StockRequest::PENDING ? 'asc' : 'desc')
                ->paginate(30),
            'counts' => StockRequest::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }
}
