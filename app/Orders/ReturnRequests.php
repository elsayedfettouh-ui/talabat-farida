<?php

namespace App\Orders;

use App\Admin\Audit;
use App\Admin\StaleState;
use App\Enums\AdminPermission;
use App\Enums\MerchantOrderStatus as S;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Notifications\Inbox;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Buyers' return requests (docs/15-pre-launch.md, part 29, D-457 to D-460). A request is for one
 * delivered shipment inside the return window; the products the buyer marks are a note for the store.
 * Only the super admin decides: approving moves the whole shipment to "returned" through Transitions,
 * so its rules (and the merchant's statement) stay the same as a return made by hand.
 */
final class ReturnRequests
{
    public function __construct(private readonly Transitions $transitions, private readonly Notify $notify, private readonly Inbox $inbox) {}

    /** The buyer may ask now: delivered, inside the window, and no request waiting. */
    public static function canAsk(MerchantOrder $part): bool
    {
        return $part->status === S::Delivered && Transitions::inReturnWindow($part)
            && ! ReturnRequest::query()->where('merchant_order_id', $part->id)->where('status', ReturnRequest::PENDING)->exists();
    }

    /**
     * @param  list<int>  $itemIds  Lines of this shipment, at least one.
     *
     * @throws StaleState When the shipment cannot be returned any more, or a request already waits.
     */
    public function ask(Order $order, int $partId, array $itemIds, string $reason, ?string $note): ReturnRequest
    {
        $request = DB::transaction(function () use ($order, $partId, $itemIds, $reason, $note) {
            $part = MerchantOrder::query()->where('order_id', $order->id)->whereKey($partId)->lockForUpdate()->first();
            if (! $part || ! self::canAsk($part)) {
                throw new StaleState(__('returns.cannot'));
            }
            $lines = $part->items()->whereKey($itemIds)->pluck('id')->all();
            if ($lines === [] || count($lines) !== count(array_unique($itemIds))) {
                throw new StaleState(__('returns.cannot'));
            }

            return ReturnRequest::query()->create([
                'order_id' => $order->id,
                'merchant_order_id' => $part->id,
                'items' => array_map('intval', $lines),
                'reason' => $reason,
                'note' => $note === '' ? null : $note,
                'status' => ReturnRequest::PENDING,
            ]);
        });
        $this->inbox->admins('notifications.admin.return_request', ['number' => $order->number], route('admin.returns', absolute: false), AdminPermission::Orders);
        $this->notify->returnAsked($request);

        return $request;
    }

    /** The shipment becomes "returned"; the buyer hears of it. @throws StaleState */
    public function approve(ReturnRequest $request): void
    {
        $request = DB::transaction(function () use ($request) {
            $locked = $this->pending($request);
            $this->transitions->move($locked->part, S::Delivered, S::Returned, Transitions::ADMIN,
                __('returns.audit_reason', ['reason' => $locked->reasonLabel()]));
            $locked->forceFill(['status' => ReturnRequest::APPROVED, 'admin_id' => Auth::guard('admin')->id(), 'decided_at' => now()])->save();

            return $locked;
        });
        $this->notify->returnDecision($request, 'return_approved');
    }

    /** @throws StaleState */
    public function reject(ReturnRequest $request, string $reason): void
    {
        $request = DB::transaction(function () use ($request, $reason) {
            $locked = $this->pending($request);
            $locked->forceFill([
                'status' => ReturnRequest::REJECTED, 'reject_reason' => $reason,
                'admin_id' => Auth::guard('admin')->id(), 'decided_at' => now(),
            ])->save();
            Audit::record('order.return_rejected', $locked->order, [__('returns.title') => [$locked->reasonLabel(), null]], $reason);

            return $locked;
        });
        $this->notify->returnDecision($request, 'return_rejected');
    }

    private function pending(ReturnRequest $request): ReturnRequest
    {
        $locked = ReturnRequest::query()->with(['part.order', 'order'])->whereKey($request->id)->lockForUpdate()->first();
        if (! $locked || $locked->status !== ReturnRequest::PENDING) {
            throw new StaleState(__('returns.stale'));
        }

        return $locked;
    }
}
