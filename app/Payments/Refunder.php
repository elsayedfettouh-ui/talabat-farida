<?php

namespace App\Payments;

use App\Admin\StaleState;
use App\Enums\PaymentStatus;
use App\Models\Admin;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Support\Amount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Money back to the buyer's card (D-143, docs/07-payments-shipping.md, part 7):
 * automatic for a cancelled shipment or a payment that came after the order was void,
 * and by the super admin for a returned shipment. A refund never passes what is left
 * of its shipment or of the payment. The row is written first, then the gateway is asked,
 * so a gateway failure never undoes the cancel.
 */
class Refunder
{
    public function __construct(private readonly Moyasar $gateway) {}

    /** What is left to refund of a payment: refunds that went through or are on their way count. */
    public static function leftOfPayment(Payment $payment): string
    {
        return Amount::sub($payment->amount, self::taken($payment->refunds()));
    }

    public static function leftOfPart(MerchantOrder $part): string
    {
        return Amount::sub($part->total, self::taken($part->refunds()));
    }

    /** A cancelled shipment of a paid order gets its total back. */
    public function cancelled(MerchantOrder $part): ?Refund
    {
        $payment = $part->order->paidPayment()->first();
        if (! $payment) {
            return null;
        }

        return $this->start($payment, $part, null, null, null);
    }

    /**
     * The super admin refunds a returned shipment.
     *
     * @throws StaleState when the amount is more than what is left.
     */
    public function returned(MerchantOrder $part, string $amount, ?string $reason, Admin $admin): Refund
    {
        $payment = $part->order->paidPayment()->first() ?? throw new StaleState(__('payments.refund.none'));

        return $this->start($payment, $part, $amount, $reason, $admin) ?? throw new StaleState(__('payments.refund.too_much'));
    }

    /** A payment that came after the order was cancelled goes back whole. */
    public function whole(Payment $payment): ?Refund
    {
        return $this->start($payment, null, null, __('payments.refund.late'), null);
    }

    /** Ask the gateway again for a refund that failed. */
    public function retry(Refund $refund): Refund
    {
        $claimed = Refund::query()->whereKey($refund->id)->where('status', Refund::FAILED)
            ->update(['status' => Refund::PENDING, 'error' => null, 'updated_at' => now()]);
        if (! $claimed) {
            throw new StaleState(__('orders.changed'));
        }

        return $this->send($refund->fresh());
    }

    /** Writes the refund under a lock on the order, then sends it. Null when nothing is left. */
    private function start(Payment $payment, ?MerchantOrder $part, ?string $amount, ?string $reason, ?Admin $admin): ?Refund
    {
        $refund = DB::transaction(function () use ($payment, $part, $amount, $reason, $admin) {
            Order::query()->whereKey($payment->order_id)->lockForUpdate()->first();
            $left = Amount::milli(self::leftOfPayment($payment));
            if ($part) {
                $left = min($left, Amount::milli(self::leftOfPart($part)));
            }
            $wanted = $amount === null ? $left : Amount::milli($amount);
            if ($wanted <= 0 || $wanted > $left) {
                return null;
            }

            $refund = new Refund(['amount' => Amount::stored($wanted), 'reason' => $reason, 'status' => Refund::PENDING]);
            $refund->payment()->associate($payment);
            $refund->merchantOrder()->associate($part);
            $refund->admin()->associate($admin);
            $refund->save();

            return $refund;
        });

        return $refund ? $this->send($refund) : null;
    }

    private function send(Refund $refund): Refund
    {
        $payment = $refund->payment;
        try {
            $this->gateway->refund($payment->gateway_id, Moyasar::toHalalas($refund->amount));
            $refund->forceFill(['status' => Refund::SUCCEEDED, 'error' => null])->save();
        } catch (Throwable $e) {
            Log::error('Refund '.$refund->id.' failed: '.$e->getMessage());
            $refund->forceFill(['status' => Refund::FAILED, 'error' => mb_substr($e->getMessage(), 0, 255)])->save();
        }
        $this->settle($payment);

        return $refund;
    }

    /** The order's payment state from the refunds that went through (part 5). */
    private function settle(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $order = Order::query()->whereKey($payment->order_id)->lockForUpdate()->first();
            if (! $order->payment_status->isPaid()) {
                return; // A void order stays void after its late payment goes back.
            }
            $back = Amount::milli(self::taken($payment->refunds()->where('status', Refund::SUCCEEDED)));
            $status = match (true) {
                $back <= 0 => PaymentStatus::Paid,
                $back >= Amount::milli($payment->amount) => PaymentStatus::Refunded,
                default => PaymentStatus::PartiallyRefunded,
            };
            $order->forceFill(['payment_status' => $status])->save();
        });
    }

    private static function taken($refunds): string
    {
        return Amount::add('0', ...$refunds->whereIn('status', [Refund::PENDING, Refund::SUCCEEDED])->pluck('amount')->map(fn ($a) => (string) $a)->all());
    }
}
