<?php

namespace App\Orders;

use App\Mail\StoreMessage;
use App\Models\Merchant;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Support\Currency;
use App\Support\Money;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Order messages by email (docs/06-orders.md, part 7, D-128, docs/14-egypt.md, part 4, D-225):
 * to the email on the order, and to the merchant's email. They are queued, and a failed one
 * never stops an order; it is written to the log. The buyer's never name a merchant (D-036).
 */
final class Notify
{
    public function placed(Order $order): void
    {
        $this->send($order->email, 'placed', [
            'number' => $order->number,
            'total' => Money::fromStored($order->total).' '.Currency::symbol(),
        ], route('track', $order->number), __('mail.track'));
        foreach ($order->merchantOrders as $part) {
            $this->send($part->merchant->email, 'merchant_new', ['number' => $order->number], url('/merchant/orders/'.$order->number), __('mail.panel'));
        }
    }

    /** "Shipped" changes the status only; no carrier or tracking number (D-233). */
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
        $order = $part->order;
        $this->send($order->email, 'cancelled_part', ['number' => $order->number, 'reason' => $part->cancel_reason], route('track', $order->number), __('mail.track'));
    }

    /** Merchants hear about decisions on their account and products by email too (D-108, D-148). */
    public function toMerchant(Merchant $merchant, string $event, array $replace = []): void
    {
        $this->send($merchant->email, 'merchant.'.$event, $replace, url('/merchant'), __('mail.panel'));
    }

    public function cancelledByBuyer(Order $order): void
    {
        $this->send($order->email, 'cancelled_all', ['number' => $order->number], route('track', $order->number), __('mail.track'));
        foreach ($order->merchantOrders as $part) {
            $this->send($part->merchant->email, 'merchant_cancelled', ['number' => $order->number], url('/merchant/orders/'.$order->number), __('mail.panel'));
        }
    }

    private function toBuyer(MerchantOrder $part, string $event): void
    {
        $order = $part->order;
        $key = $order->merchantOrders()->count() > 1 ? $event.'_part' : $event;
        $this->send($order->email, $key, ['number' => $order->number], route('track', $order->number), __('mail.track'));
    }

    /** $key is under orders.notify, with a title and a text. */
    private function send(?string $email, string $key, array $replace, ?string $url = null, ?string $button = null): void
    {
        if (! $email) {
            return;
        }
        try {
            Mail::to($email)->queue(new StoreMessage(
                __('orders.notify.'.$key.'.title', $replace),
                [__('orders.notify.'.$key.'.text', $replace)],
                $url,
                $button,
            ));
        } catch (Throwable $e) {
            Log::error('Order email not sent: '.$e->getMessage());
        }
    }
}
