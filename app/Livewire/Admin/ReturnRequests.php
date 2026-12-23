<?php

namespace App\Livewire\Admin;

use App\Admin\StaleState;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Models\ReturnRequest;
use App\Orders\ReturnRequests as Requests;
use App\Orders\Transitions;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Buyers' return requests, waiting for the super admin (docs/15-pre-launch.md, part 29, D-460).
 * Approving moves the shipment to "returned" by the usual rules; rejecting needs a reason the buyer sees.
 */
class ReturnRequests extends Component
{
    use AdminScreen;
    use WithPagination;

    public const NEEDS = 'orders';

    #[Url(except: ReturnRequest::PENDING)]
    public string $tab = ReturnRequest::PENDING;

    public ?int $rejecting = null;

    public string $reason = '';

    public function updatedTab(): void
    {
        $this->tab = in_array($this->tab, [ReturnRequest::PENDING, ReturnRequest::APPROVED, ReturnRequest::REJECTED], true) ? $this->tab : ReturnRequest::PENDING;
        $this->resetPage();
        $this->cancel();
    }

    public function approve(int $id, Requests $requests): void
    {
        $this->cancel();
        $request = ReturnRequest::query()->find($id);
        try {
            $request ?? throw new StaleState(__('returns.stale'));
            $requests->approve($request);
        } catch (StaleState $e) {
            $this->dispatch('toast', message: $e->getMessage());

            return;
        }
        $this->dispatch('toast', message: __('returns.admin.approved'));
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

    public function reject(Requests $requests): void
    {
        $this->reason = trim($this->reason);
        $this->validate(['reason' => ['required', 'string', 'min:5', 'max:255']], [], ['reason' => __('admin.reason')]);
        $request = ReturnRequest::query()->find((int) $this->rejecting);
        try {
            $request ?? throw new StaleState(__('returns.stale'));
            $requests->reject($request, $this->reason);
        } catch (StaleState $e) {
            $this->cancel();
            $this->dispatch('toast', message: $e->getMessage());

            return;
        }
        $this->cancel();
        $this->dispatch('toast', message: __('returns.admin.rejected'));
    }

    public function render(): View
    {
        $requests = ReturnRequest::query()->where('status', $this->tab)
            ->with(['order:id,number', 'part.merchant:id,trade_name', 'part.items', 'admin:id,name'])
            ->orderBy($this->tab === ReturnRequest::PENDING ? 'id' : 'decided_at', $this->tab === ReturnRequest::PENDING ? 'asc' : 'desc')
            ->paginate(30);

        return view('livewire.admin.return-requests', [
            'requests' => $requests,
            'counts' => ReturnRequest::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'inWindow' => fn (ReturnRequest $r) => Transitions::inReturnWindow($r->part),
        ]);
    }
}
