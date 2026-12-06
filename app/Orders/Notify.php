<?php

namespace App\Orders;

use App\Auth\SmsSender;
use App\Models\Merchant;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Support\Currency;
use App\Support\Money;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Order messages (docs/06-orders.md, part 7, D-128). They go through the SMS sender,
 * which writes to the log until section 07. A failed message never stops an order.
 * The buyer's messages never name a merchant (D-036).
 */
final class Notify
{
    public function __construct(private readonly SmsSender $sms) {}

    public function placed(Order $order): void
    {
        $this->send($order->phone, __('orders.notify.placed', [
            'number' => $order->number,
            'total' => Money::fromStored($order->total).' '.Currency::symbol(),
            'url' => route('track', $order->number),
        ]));
        foreach ($order->merchantOrders as $part) {
            $this->send($part->merchant->phone, __('orders.notify.merchant_new', ['number' => $order->number]));
        }
    }

    /** With the carrier and tracking number when the merchant wrote them (D-145). */
    public function shipped(MerchantOrder $part): void
    {
        $extra = match (true) {
            $part->carrier && $part->tracking_number => __('orders.notify.tracking_both', ['carrier' => $part->carrier, 'number' => $part->tracking_number]),
            (bool) $part->tracking_number => __('orders.notify.tracking_number', ['number' => $part->tracking_number]),
            (bool) $part->carrier => __('orders.notify.tracking_carrier', ['carrier' => $part->carrier]),
            default => '',
        };
        $this->toBuyer($part, 'shipped', $extra);
    }

    public function delivered(MerchantOrder $part): void
    {
        $this->toBuyer($part, 'delivered');
    }

    public function cancelledBySeller(MerchantOrder $part): void
    {
        $this->send($part->order->phone, __('orders.notify.cancelled_part', ['number' => $part->order->number, 'reason' => $part->cancel_reason]).$this->refundNote($part->order));
    }

    /** Merchants hear about decisions on their account and products by text too (D-108, D-148). */
    public function toMerchant(Merchant $merchant, string $event, array $replace = []): void
    {
        $this->send($merchant->phone, __('orders.notify.merchant.'.$event, $replace));
    }

    /** Paid orders tell the buyer the money goes back to the card (part 5). */
    private function refundNote(Order $order): string
    {
        return $order->payment_status->isPaid() ? ' '.__('orders.notify.refund_note') : '';
    }

    public function cancelledByBuyer(Order $order): void
    {
        $this->send($order->phone, __('orders.notify.cancelled_all', ['number' => $order->number]).$this->refundNote($order));
        foreach ($order->merchantOrders as $part) {
            $this->send($part->merchant->phone, __('orders.notify.merchant_cancelled', ['number' => $order->number]));
        }
    }

    private function toBuyer(MerchantOrder $part, string $event, string $extra = ''): void
    {
        $order = $part->order;
        $key = $order->merchantOrders()->count() > 1 ? $event.'_part' : $event;
        $this->send($order->phone, __('orders.notify.'.$key, ['number' => $order->number]).$extra);
    }

    private function send(?string $phone, string $message): void
    {
        if (! $phone) {
            return;
        }
        try {
            $this->sms->send($phone, $message);
        } catch (Throwable $e) {
            Log::error('Order message not sent: '.$e->getMessage());
        }
    }
}
