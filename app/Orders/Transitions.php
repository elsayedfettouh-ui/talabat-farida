<?php

namespace App\Orders;

use App\Admin\Audit;
use App\Admin\StaleState;
use App\Enums\MerchantOrderStatus as S;
use App\Enums\PaymentStatus;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Payments\Refunder;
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

    /** Cancels a card order whose payment never came (docs/07-payments-shipping.md, part 6). */
    public const SYSTEM = 'system';

    /** The return window after delivery (D-125). */
    public const RETURN_DAYS = 7;

    /** [from, to, who] — the table in docs/06-orders.md, part 3, and the system cancel (07, part 5). */
    public const TABLE = [
        [S::New, S::Shipped, self::MERCHANT], [S::New, S::Shipped, self::ADMIN],
        [S::Shipped, S::Delivered, self::MERCHANT], [S::Shipped, S::Delivered, self::ADMIN],
        [S::New, S::Cancelled, self::CUSTOMER], [S::New, S::Cancelled, self::MERCHANT],
        [S::New, S::Cancelled, self::ADMIN], [S::Shipped, S::Cancelled, self::ADMIN],
        [S::Delivered, S::Returned, self::ADMIN],
        [S::Shipped, S::New, self::ADMIN], [S::Delivered, S::Shipped, self::ADMIN],
        [S::New, S::Cancelled, self::SYSTEM],
    ];

    public function __construct(private readonly Notify $notify, private readonly Refunder $refunder) {}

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
            if ($f === $part->status && $w === $who && ! in_array($who, [self::CUSTOMER, self::SYSTEM], true)
                && ($t !== S::Returned || self::inReturnWindow($part))) {
                $moves[] = $t;
            }
        }

        return $moves;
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
     * @param  array{carrier?: ?string, tracking_number?: ?string}  $tracking  Optional, when shipping (D-145).
     *
     * @throws StaleState
     */
    public function move(MerchantOrder $part, S $seen, S $to, string $who, ?string $reason = null, array $tracking = []): MerchantOrder
    {
        [$part, $tell] = DB::transaction(function () use ($part, $seen, $to, $who, $reason, $tracking) {
            $locked = MerchantOrder::query()->whereKey($part->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;
            if ($from !== $seen) {
                throw new StaleState(__('orders.changed'));
            }
            if (! self::allowed($from, $to, $who) || ! $locked->order->payment_status->shownToMerchants()) {
                throw new StaleState(__('orders.not_allowed'));
            }
            if ($to === S::Returned && ! self::inReturnWindow($locked)) {
                throw new StaleState(__('orders.return_late'));
            }

            if ($to === S::Shipped && $from === S::New) {
                $locked->fill(self::tracking($tracking));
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

        // A paid shipment that is cancelled gets its money back (D-143).
        if ($to === S::Cancelled && $part->order->payment_status->isPaid()) {
            $this->refunder->cancelled($part);
        }

        match ($tell) {
            'shipped' => $this->notify->shipped($part),
            'delivered' => $this->notify->delivered($part),
            'cancelled' => $this->notify->cancelledBySeller($part),
            default => null,
        };

        return $part;
    }

    /**
     * The buyer's message for this move, if any. Moves forward and cancels only; corrections
     * and returns send none. "Shipped" and "delivered" go once per shipment, so moving forward
     * again after a correction sends nothing (docs/06-orders.md, part 7, BUG-010, D-209).
     */
    private function tell(MerchantOrder $part, S $from, S $to): ?string
    {
        if ($to === S::Shipped && $from === S::New && ! $part->buyer_told_shipped_at) {
            $part->buyer_told_shipped_at = now();

            return 'shipped';
        }
        if ($to === S::Delivered && ! $part->buyer_told_delivered_at) {
            $part->buyer_told_delivered_at = now();

            return 'delivered';
        }

        return $to === S::Cancelled ? 'cancelled' : null;
    }

    /**
     * The carrier and tracking number, changed while the shipment is on its way (D-145).
     *
     * @param  array{carrier?: ?string, tracking_number?: ?string}  $tracking
     *
     * @throws StaleState
     */
    public function track(MerchantOrder $part, array $tracking, string $who): MerchantOrder
    {
        return DB::transaction(function () use ($part, $tracking, $who) {
            $locked = MerchantOrder::query()->whereKey($part->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== S::Shipped) {
                throw new StaleState(__('orders.changed'));
            }
            $before = $locked->only(['carrier', 'tracking_number']);
            $locked->fill(self::tracking($tracking))->save();

            if ($who === self::ADMIN && $before !== $locked->only(['carrier', 'tracking_number'])) {
                Audit::record('order.tracking', $locked->order, [
                    __('orders.shipment', ['n' => $this->position($locked)]).' — '.$locked->merchant->trade_name => [
                        trim(implode(' ', array_filter($before))), trim(implode(' ', array_filter($locked->only(['carrier', 'tracking_number'])))),
                    ],
                ]);
            }

            return $locked;
        });
    }

    /** The buyer cancels the whole order while nothing has shipped (D-124). @throws StaleState */
    public function cancelByBuyer(Order $order): void
    {
        // Before payment nothing was sent and nothing was paid: just let the stock go (part 5).
        if ($order->payment_status === PaymentStatus::Pending) {
            if (! $this->voidUnpaid($order, self::CUSTOMER, null)) {
                throw new StaleState(__('orders.not_allowed'));
            }

            return;
        }

        DB::transaction(function () use ($order) {
            $parts = MerchantOrder::query()->where('order_id', $order->id)->orderBy('id')->lockForUpdate()->get();
            if ($parts->isEmpty() || $parts->contains(fn (MerchantOrder $p) => $p->status !== S::New)) {
                throw new StaleState(__('orders.not_allowed'));
            }
            foreach ($parts as $part) {
                $this->apply($part, S::New, S::Cancelled, self::CUSTOMER, null);
            }
        });

        $order = $order->fresh('merchantOrders.merchant');
        if ($order->payment_status->isPaid()) {
            foreach ($order->merchantOrders as $part) {
                $this->refunder->cancelled($part);
            }
        }
        $this->notify->cancelledByBuyer($order);
    }

    /**
     * Cancels a card order that was never paid, by the buyer or when its time ran out.
     * No messages: nobody was told about it yet (docs/07-payments-shipping.md, parts 5 and 6).
     */
    public function voidUnpaid(Order $order, string $who, ?string $reason): bool
    {
        return DB::transaction(function () use ($order, $who, $reason) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();
            if ($locked->payment_status !== PaymentStatus::Pending) {
                return false;
            }
            $parts = MerchantOrder::query()->where('order_id', $locked->id)->orderBy('id')->lockForUpdate()->get();
            foreach ($parts as $part) {
                if ($part->status === S::New) {
                    $this->apply($part, S::New, S::Cancelled, $who, $reason);
                }
            }
            $locked->forceFill(['payment_status' => PaymentStatus::Void, 'payment_expires_at' => null])->save();

            return true;
        });
    }

    /** @param  array{carrier?: ?string, tracking_number?: ?string}  $tracking */
    private static function tracking(array $tracking): array
    {
        $clean = fn (?string $v) => ($v = trim((string) $v)) === '' ? null : mb_substr($v, 0, 50);

        return ['carrier' => $clean($tracking['carrier'] ?? null), 'tracking_number' => $clean($tracking['tracking_number'] ?? null)];
    }

    private function apply(MerchantOrder $part, S $from, S $to, string $who, ?string $reason): void
    {
        $part->status = $to;
        match (true) {
            $to === S::Shipped && $from === S::New => $part->shipped_at = now(),
            $to === S::Delivered => $part->delivered_at = now(),
            $to === S::New => $part->forceFill(['shipped_at' => null, 'carrier' => null, 'tracking_number' => null]),
            $to === S::Shipped && $from === S::Delivered => $part->delivered_at = null,
            default => null,
        };
        if ($to === S::Cancelled) {
            $part->forceFill(['cancelled_at' => now(), 'cancelled_by' => $who, 'cancel_reason' => $who === self::CUSTOMER ? null : $reason]);
            if ($from === S::Shipped) {
                $part->forceFill(['carrier' => null, 'tracking_number' => null]);
            }
            $this->restock($part);
        }
        if ($to === S::Returned) {
            // The stock does not come back by itself (D-125).
            $part->forceFill(['returned_at' => now(), 'return_reason' => $reason]);
        }
        $part->save();
    }

    /** Cancelled quantities go back to their variants, even deleted or suspended ones (part 3). */
    private function restock(MerchantOrder $part): void
    {
        $items = $part->items()->orderBy('product_variant_id')->get();
        foreach ($items as $item) {
            ProductVariant::withTrashed()->whereKey($item->product_variant_id)->lockForUpdate()->first()?->increment('qty', $item->qty);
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

    /** The kind of move, for the button and the log: ship, deliver, cancel, return or back. */
    public static function verb(S $from, S $to): string
    {
        return match (true) {
            $to === S::Cancelled => 'cancel',
            $to === S::Returned => 'return',
            $to === S::Shipped && $from === S::New => 'ship',
            $to === S::Delivered => 'deliver',
            default => 'back',
        };
    }
}
