<?php

namespace App\Payments;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Orders\Notify;
use App\Orders\Transitions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Card payments for orders (docs/07-payments-shipping.md, parts 3 to 6). The state of a
 * payment is always read from Moyasar with the secret key, never taken from the browser or
 * the webhook body. Applying the same payment twice changes nothing the second time.
 */
class CardPayments
{
    /** Minutes a card order holds its stock while waiting for payment (D-142). */
    public const HOLD_MINUTES = 30;

    public function __construct(
        private readonly Moyasar $gateway,
        private readonly Notify $notify,
        private readonly Refunder $refunder,
        private readonly Transitions $transitions,
    ) {}

    /**
     * Reads the payment from Moyasar and applies it to its order.
     *
     * @param  ?Order  $expected  When given, a payment for another order is ignored.
     * @return ?Order The order, or null when the payment is not for an order of this store.
     */
    public function sync(string $paymentId, ?Order $expected = null): ?Order
    {
        return $this->apply($this->gateway->fetch($paymentId), $expected);
    }

    public function apply(GatewayPayment $remote, ?Order $expected = null): ?Order
    {
        if ($remote->id === '' || ! $remote->orderNumber || ($expected && $expected->number !== $remote->orderNumber)) {
            Log::warning('Moyasar payment '.$remote->id.' does not match an order here.');

            return null;
        }

        return DB::transaction(function () use ($remote) {
            $order = Order::query()->where('number', $remote->orderNumber)->lockForUpdate()->first();
            if (! $order || $order->payment_method !== PaymentMethod::Card) {
                Log::warning('Moyasar payment '.$remote->id.' names order '.$remote->orderNumber.', which is not a card order.');

                return null;
            }

            $payment = Payment::query()->where('gateway_id', $remote->id)->first() ?? new Payment(['gateway' => Moyasar::GATEWAY, 'gateway_id' => $remote->id]);
            if ($payment->exists && $payment->order_id !== $order->id) {
                return null;
            }
            $payment->order()->associate($order);
            $payment->fill([
                'method' => $remote->method,
                'card_brand' => $remote->brand,
                'card_last4' => $remote->last4,
                'amount' => Moyasar::fromHalalas($remote->amount),
                'currency' => $remote->currency !== '' ? $remote->currency : Moyasar::CURRENCY,
                'status' => mb_substr($remote->status, 0, 20),
                'message' => $remote->message,
            ])->save();

            if (! $remote->paid()) {
                return $order;
            }
            if ($remote->currency !== Moyasar::CURRENCY || $remote->amount !== Moyasar::toHalalas($order->total)) {
                Log::error('Moyasar payment '.$remote->id.' amount does not match order '.$order->number.'.');

                return $order;
            }

            if ($order->payment_status === PaymentStatus::Pending) {
                $order->forceFill(['payment_status' => PaymentStatus::Paid, 'paid_at' => now(), 'payment_expires_at' => null])->save();
                // Now the merchants see it, and the messages go out once (part 5).
                DB::afterCommit(fn () => $this->notify->placed($order->fresh('merchantOrders.merchant')));
            } elseif ($order->payment_status === PaymentStatus::Void && ! $payment->refunds()->exists()) {
                // Paid after the order was cancelled: all of it goes back.
                DB::afterCommit(fn () => $this->refunder->whole($payment->fresh()));
            }

            return $order;
        });
    }

    /** Cancels card orders whose time ran out (part 6). Returns how many were cancelled. */
    public function expireDue(): int
    {
        $count = 0;
        $due = Order::query()->where('payment_status', PaymentStatus::Pending)->where('payment_expires_at', '<=', now())->pluck('id');
        foreach ($due as $id) {
            $count += (int) $this->expire(Order::query()->find($id));
        }

        return $count;
    }

    private function expire(Order $order): bool
    {
        // The webhook may be late: ask Moyasar about each payment first.
        foreach ($order->payments()->where('status', '!=', 'failed')->pluck('gateway_id') as $id) {
            try {
                $this->sync($id, $order);
            } catch (Throwable $e) {
                Log::warning('Could not check payment '.$id.' before expiring order '.$order->number.': '.$e->getMessage());

                return false; // Try again next minute.
            }
        }

        return $this->transitions->voidUnpaid($order, Transitions::SYSTEM, __('payments.expired_reason'));
    }
}
