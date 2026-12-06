{{--
    How the buyer pays and where the payment stands (docs/07-payments-shipping.md, part 12):
    the method, its state, "pay now" while a card order waits, and the money sent back.
--}}
@php($refunds = $order->payment_method === \App\Enums\PaymentMethod::Card ? \App\Models\Refund::query()->whereIn('payment_id', $order->payments()->select('id'))->orderBy('id')->get() : collect())
<div class="rev">
    <div>
        <h3>{{ __('store.checkout.payment') }}</h3>
        {{ $order->payment_method->label() }}
        @if ($order->payment_method === \App\Enums\PaymentMethod::Card)
            <br><span class="muted">{{ $order->payment_status->label() }}</span>
        @endif
        @foreach ($refunds as $refund)
            <br><span class="small">{{ __($refund->status === \App\Models\Refund::SUCCEEDED ? 'payments.refund.buyer_line' : 'payments.refund.buyer_pending', ['amount' => \App\Support\Money::fromStored($refund->amount).' '.\App\Support\Currency::symbol()]) }}</span>
        @endforeach
        @if ($order->awaitingPayment())
            <div style="margin-top:10px"><x-button :href="\App\Http\Controllers\PaymentController::link($order)">{{ __('payments.page.continue') }}</x-button></div>
        @endif
    </div>
</div>
