@props(['review'])
{{-- Cart and checkout totals: products, shipping per shipment, and the tax inside (docs/06-orders.md, part 8). --}}
@php($count = count($review->shipments()))
<dl>
    <dt>{{ __('store.cart.products') }}</dt><dd><x-price :amount="\App\Support\Money::format($review->totalMinor)" /></dd>
    <dt>{{ __('store.cart.shipping') }}@if ($count > 1) <span class="small muted">({{ __('store.cart.shipments', ['n' => $count]) }})</span>@endif</dt>
    <dd><x-price :amount="\App\Support\Money::format($review->shippingMinor())" /></dd>
    <dt><strong>{{ __('store.cart.total') }}</strong></dt><dd><x-price :amount="\App\Support\Money::format($review->grandMinor())" /></dd>
    @if ($review->taxMinor() > 0)
        <dt class="small muted">{{ __('store.cart.tax_inside') }}</dt><dd class="small muted num">{{ \App\Support\Money::format($review->taxMinor()) }}</dd>
    @endif
</dl>
