<?php

namespace App\Orders;

use App\Enums\AdminPermission;
use App\Enums\MerchantPermission;
use App\Mail\StoreMessage;
use App\Models\Merchant;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\SpecialRequest;
use App\Notifications\Inbox;
use App\Support\Currency;
use App\Support\Language;
use App\Support\Money;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Order messages by email (docs/06-orders.md, part 7, D-128, docs/14-egypt.md, part 4, D-225):
 * to the email on the order, and to the merchant's email. They are queued, and a failed one
 * never stops an order; it is written to the log. The buyer's never name a merchant (D-036).
 * The same moments write the in-site notifications (docs/15-pre-launch.md, part 9).
 */
final class Notify
{
    public function __construct(private readonly Inbox $inbox) {}

    public function placed(Order $order): void
    {
        // The buyer may be on an English page; every message is Arabic (docs/15-pre-launch.md, part 54, D-539).
        Language::in(Language::ARABIC, fn () => $this->tellPlaced($order));
    }

    private function tellPlaced(Order $order): void
    {
        $this->send($order->email, 'placed', [
            'number' => $order->number,
            'total' => Money::fromStored($order->total).' '.Currency::symbol(),
        ], route('track', $order->number), __('mail.track'));
        // Merchants hear of it once the store confirms it with the buyer (docs/15-pre-launch.md, part 20.5, D-412).
        $this->inbox->admins('notifications.admin.new_order', ['number' => $order->number], route('admin.orders.show', $order->number, absolute: false), AdminPermission::Orders);
        $this->toStore($order, 'admin_new');
    }

    /** @param  list<int>  $partIds  The shipments just confirmed: their merchants get "new order". */
    public function confirmed(Order $order, array $partIds): void
    {
        foreach ($order->merchantOrders->whereIn('id', $partIds) as $part) {
            $this->send($part->merchant->email, 'merchant_new', ['number' => $order->number], url('/merchant/orders/'.$order->number), __('mail.panel'));
            $this->toMerchantOrder($part->merchant, 'merchant_new', $order);
        }
    }

    /** The store could not reach the buyer to confirm (D-408). Merchants never saw the order. */
    public function unreachable(Order $order): void
    {
        $this->send($order->email, 'cancelled_unreachable', ['number' => $order->number], route('track', $order->number), __('mail.track'));
        $this->toBuyerInbox($order, 'cancelled_unreachable');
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

    /** $byMerchant: the merchant cancelled it, so the admins hear of it too (part 9.2). */
    public function cancelledBySeller(MerchantOrder $part, bool $byMerchant = false): void
    {
        $order = $part->order;
        $key = self::partKey($order, 'cancelled');
        $this->send($order->email, $key, ['number' => $order->number, 'reason' => $part->cancel_reason], route('track', $order->number), __('mail.track'));
        $this->toBuyerInbox($order, $key);
        if ($byMerchant) {
            $this->inbox->admins('notifications.admin.merchant_cancelled', ['name' => $part->merchant->trade_name, 'number' => $order->number], route('admin.orders.show', $order->number, absolute: false), AdminPermission::Orders);
        }
    }

    /** Merchants hear about decisions on their account and products by email too (D-108, D-148). */
    public function toMerchant(Merchant $merchant, string $event, array $replace = [], ?int $product = null): void
    {
        $this->send($merchant->email, 'merchant.'.$event, $replace, url('/merchant'), __('mail.panel'));
        $this->inbox->merchantDecision($merchant, $event, $replace, $product);
    }

    /** The shipment became "returned": its merchant gets an email and the bell (part 29, D-460). */
    public function returnedToMerchant(MerchantOrder $part): void
    {
        $order = $part->order;
        $this->send($part->merchant->email, 'merchant_returned', ['number' => $order->number], url('/merchant/orders/'.$order->number), __('mail.panel'));
        $this->toMerchantOrder($part->merchant, 'merchant_returned', $order);
    }

    /** The store decided on a buyer's return request: return_approved or return_rejected (part 29). */
    public function returnDecision(ReturnRequest $request, string $key): void
    {
        $order = $request->order;
        $this->send($order->email, $key, ['number' => $order->number, 'reason' => (string) $request->reject_reason], route('track', $order->number), __('mail.track'));
        $this->toBuyerInbox($order, $key);
    }

    /** @param  list<int>  $seen  Shipments their merchants were shown; the others they never saw (D-412). */
    public function cancelledByBuyer(Order $order, array $seen): void
    {
        Language::in(Language::ARABIC, fn () => $this->tellCancelledByBuyer($order, $seen));
    }

    /** @param  list<int>  $seen */
    private function tellCancelledByBuyer(Order $order, array $seen): void
    {
        $this->send($order->email, 'cancelled_all', ['number' => $order->number], route('track', $order->number), __('mail.track'));
        $this->toBuyerInbox($order, 'cancelled_all');
        foreach ($order->merchantOrders->whereIn('id', $seen) as $part) {
            $this->send($part->merchant->email, 'merchant_cancelled', ['number' => $order->number], url('/merchant/orders/'.$order->number), __('mail.panel'));
            $this->toMerchantOrder($part->merchant, 'merchant_cancelled', $order);
        }
        $this->toStore($order, 'admin_cancelled');
    }

    /** The buyer asked to return a shipment; the bell is written by ReturnRequests (part 29, D-521). */
    public function returnAsked(ReturnRequest $request): void
    {
        Language::in(Language::ARABIC, fn () => $this->toStore($request->order, 'admin_return', ['reason' => $request->reasonLabel()], route('admin.returns'), __('mail.returns')));
    }

    /** A new "order from the Gulf"; the bell is written by SpecialRequests (part 58.11, D-560). Never the buyer's name or phone. */
    public function specialAsked(SpecialRequest $request): void
    {
        Language::in(Language::ARABIC, function () use ($request) {
            $more = [__('special.admin.item').': '.$request->title(200)];
            if ($request->budget !== null) {
                $more[] = __('special.admin.budget').': '.Money::fromStored($request->budget).' '.Currency::symbol();
            }
            foreach (OrderAlerts::emails() as $email) {
                $this->send($email, 'admin_special', ['number' => $request->number, 'city' => $request->city], route('admin.requests.show', $request->number), __('mail.order'), $more);
            }
        });
    }

    /** One email to each address in the settings page (D-520, D-521). Never the buyer's name or phone. */
    private function toStore(Order $order, string $key, array $replace = [], ?string $url = null, ?string $button = null): void
    {
        foreach (OrderAlerts::emails() as $email) {
            $this->send($email, $key, $replace + [
                'number' => $order->number,
                'total' => Money::fromStored($order->total).' '.Currency::symbol(),
                'city' => $order->city,
            ], $url ?? route('admin.orders.show', $order->number), $button ?? __('mail.order'));
        }
    }

    private function toBuyer(MerchantOrder $part, string $event): void
    {
        $order = $part->order;
        $key = self::partKey($order, $event);
        $this->send($order->email, $key, ['number' => $order->number], route('track', $order->number), __('mail.track'));
        $this->toBuyerInbox($order, $key);
    }

    /** An order of one shipment is told as "your order", not "a shipment of it" (docs/15-pre-launch.md, part 51, D-536). */
    private static function partKey(Order $order, string $event): string
    {
        return $order->merchantOrders()->count() > 1 ? $event.'_part' : $event;
    }

    /** Only an order on a buyer's account (D-249); never a merchant's name (D-036). */
    private function toBuyerInbox(Order $order, string $key): void
    {
        $this->inbox->customer($order->customer_id, 'orders.notify.'.$key.'.title', ['number' => $order->number], route('account.order', $order->number, absolute: false));
    }

    private function toMerchantOrder(Merchant $merchant, string $key, Order $order): void
    {
        $this->inbox->merchant($merchant, 'orders.notify.'.$key.'.title', ['number' => $order->number], route('merchant.orders.show', $order->number, absolute: false), MerchantPermission::Orders->value);
    }

    /**
     * @param  string  $key  Under orders.notify, with a title and a text.
     * @param  list<string>  $more  Paragraphs after the text.
     */
    private function send(?string $email, string $key, array $replace, ?string $url = null, ?string $button = null, array $more = []): void
    {
        if (! $email) {
            return;
        }
        try {
            Mail::to($email)->queue(new StoreMessage(
                __('orders.notify.'.$key.'.title', $replace),
                [__('orders.notify.'.$key.'.text', $replace), ...$more],
                $url,
                $button,
            ));
        } catch (Throwable $e) {
            Log::error('Order email not sent: '.$e->getMessage());
        }
    }
}
