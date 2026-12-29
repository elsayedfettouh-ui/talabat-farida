<?php

namespace App\Orders;

use App\Admin\Audit;
use App\Admin\StaleState;
use App\Enums\MerchantOrderStatus as S;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Models\StockMovement;
use App\Stock\Stock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every status change of a merchant's part of an order goes through here
 * (docs/06-orders.md, part 3). A move missing from the table is refused, and a part
 * whose status changed since the page showed it is refused too. Nothing changes then.
 */
final class Transitions
{
    public const CUSTOMER = 'customer';

    public const MERCHANT = 'merchant';

    public const ADMIN = 'admin';

    /** The return window after delivery (D-125, D-516). The store's own texts about it are in /admin/content. */
    public const RETURN_DAYS = 14;

    /**
     * [from, to, who] — the table in docs/06-orders.md, part 3, with the confirm step of
     * docs/15-pre-launch.md, part 20.2 (D-407): nothing ships before the store confirms it. Then it is
     * packed, then shipped (part 50, D-535); once packed, the buyer no longer cancels alone.
     */
    public const TABLE = [
        [S::New, S::Confirmed, self::ADMIN],
        [S::Confirmed, S::Ready, self::MERCHANT], [S::Confirmed, S::Ready, self::ADMIN],
        [S::Ready, S::Shipped, self::MERCHANT], [S::Ready, S::Shipped, self::ADMIN],
        [S::Shipped, S::Delivered, self::MERCHANT], [S::Shipped, S::Delivered, self::ADMIN],
        [S::New, S::Cancelled, self::CUSTOMER], [S::New, S::Cancelled, self::MERCHANT],
        [S::New, S::Cancelled, self::ADMIN],
        [S::Confirmed, S::Cancelled, self::CUSTOMER], [S::Confirmed, S::Cancelled, self::MERCHANT],
        [S::Confirmed, S::Cancelled, self::ADMIN], [S::Ready, S::Cancelled, self::MERCHANT],
        [S::Ready, S::Cancelled, self::ADMIN], [S::Shipped, S::Cancelled, self::ADMIN],
        [S::Delivered, S::Returned, self::ADMIN],
        [S::Confirmed, S::New, self::ADMIN], [S::Ready, S::Confirmed, self::ADMIN],
        [S::Shipped, S::Ready, self::ADMIN], [S::Delivered, S::Shipped, self::ADMIN],
    ];

    /** The reason shown to the buyer when the store could not reach them (D-408). */
    public const UNREACHABLE = 'unreachable';

    public function __construct(private readonly Notify $notify) {}

    public static function allowed(S $from, S $to, string $who): bool
    {
        foreach (self::TABLE as [$f, $t, $w]) {
            if ($f === $from && $t === $to && $w === $who) {
                return true;
            }
        }

        return false;
    }

    /** The moves this actor may make now, for showing buttons. @return list<S> */
    public static function next(MerchantOrder $part, string $who): array
    {
        $moves = [];
        foreach (self::TABLE as [$f, $t, $w]) {
            // Confirming is for the whole order at once, from its own box (part 20.3).
            if (self::elsewhere($part, $t)) {
                continue;
            }
            if ($f === $part->status && $w === $who && $who !== self::CUSTOMER && ! ($f === S::New && $t === S::Confirmed)
                && ($t !== S::Returned || self::inReturnWindow($part))) {
                $moves[] = $t;
            }
        }

        return $moves;
    }

    /** The order of a special request is cancelled from the request's page, which works out what goes back (docs/15-pre-launch.md, part 58.9, D-554). */
    private static function elsewhere(MerchantOrder $part, S $to): bool
    {
        return $part->hasDeposit() && in_array($to, [S::Cancelled, S::New], true);
    }

    public static function inReturnWindow(MerchantOrder $part): bool
    {
        return $part->delivered_at !== null && $part->delivered_at->greaterThan(now()->subDays(self::RETURN_DAYS));
    }

    /**
     * Move one part, by the merchant or the super admin.
     *
     * @param  S  $seen  The status the page showed; anything else means someone moved it first.
     * @param  ?string  $reason  Needed to cancel (shown to the buyer) and to return.
     * @param  bool  $settled  Called by SpecialOrders, which settles the deposit.
     *
     * @throws StaleState
     */
    public function move(MerchantOrder $part, S $seen, S $to, string $who, ?string $reason = null, bool $settled = false): MerchantOrder
    {
        [$part, $tell] = DB::transaction(function () use ($part, $seen, $to, $who, $reason, $settled) {
            $locked = MerchantOrder::query()->whereKey($part->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;
            if ($from !== $seen) {
                throw new StaleState(__('orders.changed'));
            }
            if (! self::allowed($from, $to, $who) || ! $locked->order->payment_status->shownToMerchants()) {
                throw new StaleState(__('orders.not_allowed'));
            }
            if (! $settled && self::elsewhere($locked, $to)) {
                throw new StaleState(__('special.admin.cancel_there'));
            }
            if ($to === S::Returned && ! self::inReturnWindow($locked)) {
                throw new StaleState(__('orders.return_late', ['n' => self::RETURN_DAYS]));
            }

            $tell = $this->tell($locked, $from, $to);
            $this->apply($locked, $from, $to, $who, $reason);

            if ($who === self::ADMIN) {
                Audit::record(self::action($from, $to), $locked->order, [
                    __('orders.shipment', ['n' => $this->position($locked)]).' — '.$locked->merchant->trade_name => [$from->label(), $to->label()],
                ], $reason);
            }

            return [$locked, $tell];
        });

        match ($tell) {
            'shipped' => $this->notify->shipped($part),
            'delivered' => $this->notify->delivered($part),
            'cancelled' => $this->notify->cancelledBySeller($part, $who === self::MERCHANT),
            default => null,
        };
        // The merchant hears of every return, by request or by hand (docs/15-pre-launch.md, part 29, D-460).
        if ($to === S::Returned) {
            $this->notify->returnedToMerchant($part);
        }

        return $part;
    }

    /**
     * The buyer's message for this move, if any. Moves forward and cancels only; corrections
     * and returns send none. "Shipped" and "delivered" go once per shipment, so moving forward
     * again after a correction sends nothing (docs/06-orders.md, part 7, BUG-010, D-209).
     */
    private function tell(MerchantOrder $part, S $from, S $to): ?string
    {
        if ($to === S::Shipped && $from === S::Ready && ! $part->buyer_told_shipped_at) {
            $part->buyer_told_shipped_at = now();

            return 'shipped';
        }
        if ($to === S::Delivered && ! $part->buyer_told_delivered_at) {
            $part->buyer_told_delivered_at = now();

            return 'delivered';
        }

        return $to === S::Cancelled ? 'cancelled' : null;
    }

    /** The buyer cancels the whole order while nothing is packed (D-124, D-535). @throws StaleState */
    public function cancelByBuyer(Order $order): void
    {
        $seen = DB::transaction(function () use ($order) {
            $parts = MerchantOrder::query()->where('order_id', $order->id)->orderBy('id')->lockForUpdate()->get();
            if ($parts->isEmpty() || $parts->contains(fn (MerchantOrder $p) => $p->hasDeposit() || ! in_array($p->status, S::BUYER_CANCELS, true))) {
                throw new StaleState(__('orders.not_allowed'));
            }
            // Merchants hear of it only for shipments they were shown (D-412).
            $seen = $parts->filter(fn (MerchantOrder $p) => $p->confirmed_at !== null)->pluck('id')->all();
            foreach ($parts as $part) {
                $this->apply($part, $part->status, S::Cancelled, self::CUSTOMER, null);
            }

            return $seen;
        });

        $this->notify->cancelledByBuyer($order->fresh('merchantOrders.merchant'), $seen);
    }

    /**
     * The super admin confirms the order with the buyer: every "new" shipment becomes
     * "confirmed" at once, and only then do their merchants hear of it (part 20.3, D-405, D-412).
     *
     * @throws StaleState
     */
    public function confirmOrder(Order $order): void
    {
        $parts = $this->newParts($order, function ($parts) use ($order) {
            foreach ($parts as $part) {
                $this->apply($part, S::New, S::Confirmed, self::ADMIN, null);
            }
            Audit::record('order.confirm', $order, [__('orders.status_label') => [S::New->label(), S::Confirmed->label()]]);
        });

        $this->notify->confirmed($order->fresh('merchantOrders.merchant'), $parts);
    }

    /** The store could not reach the buyer: every "new" shipment is cancelled with that reason (D-408). @throws StaleState */
    public function cancelUnreachable(Order $order): void
    {
        $reason = __('orders.unreachable_reason');
        $this->newParts($order, function ($parts) use ($order, $reason) {
            foreach ($parts as $part) {
                $this->apply($part, S::New, S::Cancelled, self::ADMIN, $reason);
            }
            Audit::record('order.unreachable', $order, [__('orders.status_label') => [S::New->label(), S::Cancelled->label()]], $reason);
        });

        $this->notify->unreachable($order->fresh());
    }

    /**
     * Locks the order's shipments and runs $change on its "new" ones; none means someone acted first.
     *
     * @param  callable(Collection<int, MerchantOrder>): void  $change
     * @return list<int> The ids of the shipments changed.
     *
     * @throws StaleState
     */
    private function newParts(Order $order, callable $change): array
    {
        return DB::transaction(function () use ($order, $change) {
            $parts = MerchantOrder::query()->where('order_id', $order->id)->orderBy('id')->lockForUpdate()->get()
                ->filter(fn (MerchantOrder $p) => $p->status === S::New)->values();
            if ($parts->isEmpty()) {
                throw new StaleState(__('orders.changed'));
            }
            if (! Order::query()->whereKey($order->id)->firstOrFail()->payment_status->shownToMerchants()) {
                throw new StaleState(__('orders.not_allowed'));
            }
            $change($parts);

            return $parts->pluck('id')->all();
        });
    }

    private function apply(MerchantOrder $part, S $from, S $to, string $who, ?string $reason): void
    {
        $part->status = $to;
        match (true) {
            $to === S::Confirmed && $from === S::New => $part->confirmed_at = now(),
            $to === S::Ready && $from === S::Confirmed => $part->ready_at = now(),
            $to === S::Shipped && $from === S::Ready => $part->shipped_at = now(),
            $to === S::Delivered => $part->delivered_at = now(),
            // Back to "new": the merchant stops seeing it until it is confirmed again (D-412).
            $to === S::New => $part->confirmed_at = null,
            $to === S::Confirmed && $from === S::Ready => $part->ready_at = null,
            $to === S::Ready && $from === S::Shipped => $part->shipped_at = null,
            $to === S::Shipped && $from === S::Delivered => $part->delivered_at = null,
            default => null,
        };
        if ($to === S::Cancelled) {
            $part->forceFill(['cancelled_at' => now(), 'cancelled_by' => $who, 'cancel_reason' => $who === self::CUSTOMER ? null : $reason]);
            $this->restock($part);
        }
        if ($to === S::Returned) {
            // The stock does not come back by itself (D-125).
            $part->forceFill(['returned_at' => now(), 'return_reason' => $reason]);
        }
        $part->save();
        if ($part->hasDeposit()) {
            SpecialOrders::follow($part);
        }
    }

    /** Cancelled quantities go back to their variants, even deleted or suspended ones (part 3). */
    private function restock(MerchantOrder $part): void
    {
        // What a special request brought never left the stock (docs/15-pre-launch.md, part 58.9, D-555).
        if ($part->hasDeposit()) {
            return;
        }
        $items = $part->items()->orderBy('product_variant_id')->get();
        foreach ($items as $item) {
            Stock::move($item->product_variant_id, StockMovement::CANCEL, $item->qty, merchantOrderId: $part->id);
        }
    }

    private function position(MerchantOrder $part): int
    {
        return MerchantOrder::query()->where('order_id', $part->order_id)->where('id', '<=', $part->id)->count();
    }

    private static function action(S $from, S $to): string
    {
        return 'order.'.self::verb($from, $to);
    }

    /** The kind of move, for the button and the log: ready, ship, deliver, cancel, return or back. */
    public static function verb(S $from, S $to): string
    {
        return match (true) {
            $to === S::Cancelled => 'cancel',
            $to === S::Returned => 'return',
            $to === S::Confirmed && $from === S::New => 'confirm',
            $to === S::Ready && $from === S::Confirmed => 'ready',
            $to === S::Shipped && $from === S::Ready => 'ship',
            $to === S::Delivered => 'deliver',
            default => 'back',
        };
    }
}
