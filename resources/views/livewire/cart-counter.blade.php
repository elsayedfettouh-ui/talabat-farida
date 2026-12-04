<a class="act" href="{{ url('/cart') }}" aria-label="{{ __('store.header.cart_count', ['count' => $count]) }}">
    <svg class="ic" aria-hidden="true"><path d="M3 4h2.5l2 11.5h10.5L20.5 7.5H6.2"/><circle cx="9" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/></svg>
    <span class="lbl">{{ __('store.header.cart') }}</span>
    <span class="count num" id="count" aria-hidden="true">{{ $count }}</span>
</a>
