@props(['review'])
{{-- Cart and checkout totals: products, shipping per shipment once a governorate is chosen (docs/14-egypt.md, part 5), and the tax inside. --}}
@php($count = count($review->shipments()))
<dl>
    <dt>{{ __('store.cart.products') }}</dt><dd><x-price :amount="\App\Support\Money::format($review->totalMinor)" /></dd>
    <dt>{{ __('store.cart.shipping') }}@if ($count > 1) <span class="small muted">({{ __('store.cart.shipments', ['n' => $count]) }})</span>@endif</dt>
    @if ($review->shippingKnown())
        <dd><x-price :amount="\App\Support\Money::format($review->shippingMinor())" /></dd>
    @else
        <dd class="small muted">{{ __('store.cart.shipping_later') }}</dd>
    @endif
    <dt><strong>{{ __('store.cart.total') }}</strong></dt><dd><x-price :amount="\App\Support\Money::format($review->grandMinor())" /></dd>
    @if ($review->taxMinor() > 0)
        <dt class="small muted">{{ __('store.cart.tax_inside') }}</dt><dd class="small muted num">{{ \App\Support\Money::format($review->taxMinor()) }}</dd>
    @endif
</dl>
