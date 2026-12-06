<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Orders\BuyerOrders;
use App\Orders\PlaceOrder;
use App\Payments\CardPayments;
use App\Payments\Moyasar;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * The card payment page and the way back from the bank (docs/07-payments-shipping.md, part 3).
 * Nothing the browser sends is trusted: every payment is read again from Moyasar.
 */
class PaymentController extends Controller
{
    /** The page link: signed, and good only while the order waits for its payment. */
    public static function link(Order $order): string
    {
        return URL::temporarySignedRoute('order.pay', $order->payment_expires_at ?? now(), ['no' => $order->number]);
    }

    public function show(CardPayments $cards, BuyerOrders $orders, string $no): View|RedirectResponse
    {
        $order = $this->cardOrder($no);
        if ($order->payment_status === PaymentStatus::Pending && ! $order->awaitingPayment()) {
            $cards->expireDue();
            $order->refresh();
        }
        if ($order->payment_status->isPaid()) {
            return $this->done($order);
        }

        return view('pages.pay', [
            'order' => $orders->open($order->number) ?? $order->load('merchantOrders.items.product.images'),
            'form' => [
                'amount' => Moyasar::toHalalas($order->total),
                'currency' => Moyasar::CURRENCY,
                'description' => __('payments.page.description', ['number' => $order->number]),
                'publishable_api_key' => (string) config('services.moyasar.publishable_key'),
                'callback_url' => route('order.paid', $order->number),
                'supported_networks' => ['mada', 'visa', 'mastercard'],
                'metadata' => ['order_number' => (string) $order->number],
            ] + self::applePay(),
            'saveUrl' => route('order.payments', $order->number),
            'ready' => Moyasar::available(),
        ]);
    }

    /** The form saves the payment id before the bank's page, so a closed tab loses nothing (part 3, step 5). */
    public function store(Request $request, CardPayments $cards, BuyerOrders $orders, string $no): JsonResponse
    {
        $order = $orders->open((int) $no) ?? abort(404);
        $id = $request->validate(['id' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/']])['id'];
        try {
            $cards->sync($id, $order);
        } catch (Throwable $e) {
            Log::warning('Could not read payment '.$id.': '.$e->getMessage());
        }

        return response()->json(['ok' => true]);
    }

    /** Moyasar sends the buyer back here with ?id=...; the status in the link is not trusted (step 7). */
    public function callback(Request $request, CardPayments $cards, string $no): RedirectResponse
    {
        $order = $this->cardOrder($no);
        $id = (string) $request->query('id', '');
        if (preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id)) {
            try {
                $cards->sync($id, $order);
            } catch (Throwable $e) {
                Log::warning('Could not read payment '.$id.' on return: '.$e->getMessage());
            }
        }
        $order->refresh();
        if ($order->payment_status->isPaid()) {
            return $this->done($order);
        }
        if ($order->payment_status !== PaymentStatus::Pending) {
            return redirect()->route('track', $order->number);
        }

        $message = $order->payments()->where('gateway_id', $id)->value('message');

        return redirect()->to(self::link($order))->with('pay_error', $message ?: __('payments.page.failed_generic'));
    }

    /**
     * Apple Pay shows the store's name in English letters only (a Moyasar rule), so it needs
     * MOYASAR_APPLE_PAY_LABEL; without it the page offers cards only.
     */
    private static function applePay(): array
    {
        $label = trim((string) config('services.moyasar.apple_pay_label'));
        if ($label === '' || ! preg_match('/^[A-Za-z0-9 .&\'-]{1,64}$/', $label)) {
            return ['methods' => ['creditcard']];
        }

        return [
            'methods' => ['creditcard', 'applepay'],
            'apple_pay' => ['country' => 'SA', 'label' => $label, 'validate_merchant_url' => 'https://api.moyasar.com/v1/applepay/initiate'],
        ];
    }

    private function cardOrder(string $no): Order
    {
        $order = Order::query()->where('number', (int) $no)->first();
        if (! $order || $order->payment_method !== PaymentMethod::Card) {
            abort(404);
        }

        return $order;
    }

    private function done(Order $order): RedirectResponse
    {
        session()->put(PlaceOrder::LAST, $order->id);
        PlaceOrder::remember(session()->driver(), $order);

        return redirect()->route('checkout.done');
    }
}
