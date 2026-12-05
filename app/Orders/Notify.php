<?php

namespace App\Orders;

use App\Auth\SmsSender;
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

    public function shipped(MerchantOrder $part): void
    {
        $this->toBuyer($part, 'shipped');
    }

    public function delivered(MerchantOrder $part): void
    {
        $this->toBuyer($part, 'delivered');
    }

    public function cancelledBySeller(MerchantOrder $part): void
    {
        $this->send($part->order->phone, __('orders.notify.cancelled_part', ['number' => $part->order->number, 'reason' => $part->cancel_reason]));
    }

    public function cancelledByBuyer(Order $order): void
    {
        $this->send($order->phone, __('orders.notify.cancelled_all', ['number' => $order->number]));
        foreach ($order->merchantOrders as $part) {
            $this->send($part->merchant->phone, __('orders.notify.merchant_cancelled', ['number' => $order->number]));
        }
    }

    private function toBuyer(MerchantOrder $part, string $event): void
    {
        $order = $part->order;
        $key = $order->merchantOrders()->count() > 1 ? $event.'_part' : $event;
        $this->send($order->phone, __('orders.notify.'.$key, ['number' => $order->number]));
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
