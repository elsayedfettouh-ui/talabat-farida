{{-- An order's totals for the buyer, everything tax included (D-130, D-137). --}}
<dl>
    <dt>{{ __('store.cart.products') }}</dt><dd><x-amount :stored="$order->itemsShown()" /></dd>
    <dt>{{ __('store.cart.shipping') }}</dt>@if ($order->shipsFree())<dd class="free">{{ __('store.free_shipping.free') }}</dd>@else<dd><x-amount :stored="$order->shippingShown()" /></dd>@endif
    @if (\App\Support\Amount::milli((string) $order->discount_total) > 0)
        <dt>{{ __('store.coupon.line', ['code' => $order->coupon_code]) }}</dt><dd class="disc">−<x-amount :stored="(string) $order->discount_total" /></dd>
    @endif
    <dt><strong>{{ __('store.cart.total') }}</strong></dt><dd><x-amount :stored="$order->total" /></dd>
    @if (\App\Support\Amount::milli($order->tax_total) > 0)
        <dt class="small muted">{{ __('store.cart.tax_inside') }}</dt><dd class="small muted num">{{ \App\Support\Money::fromStored($order->tax_total) }}</dd>
    @endif
    @if ($order->hasDeposit())
        {{-- The order of a special request (docs/15-pre-launch.md, part 58.9, D-555). --}}
        <dt>{{ __('special.paid') }}</dt><dd>−<x-amount :stored="$order->deposit()" /></dd>
        <dt><strong>{{ __('special.due') }}</strong></dt><dd><x-amount :stored="$order->liveTotal()" /></dd>
    @elseif ($order->liveTotal() !== $order->total)
        <dt>{{ __('store.orders.due') }}</dt><dd><x-amount :stored="$order->liveTotal()" /></dd>
    @endif
</dl>
