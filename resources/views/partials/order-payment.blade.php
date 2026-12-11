{{-- How the buyer pays: cash on delivery at launch (docs/14-egypt.md, part 6, D-217). --}}
<div class="rev">
    <div>
        <h3>{{ __('store.checkout.payment') }}</h3>
        {{ $order->payment_method->label() }}
    </div>
</div>
