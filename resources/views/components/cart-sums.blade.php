@props(['review', 'checkout' => false])
{{-- Cart and checkout totals: products, shipping per shipment once a governorate is chosen (docs/14-egypt.md, part 5), and the tax inside.
     On the checkout page the shipping line asks for the governorate instead (docs/15-pre-launch.md, part 19).
     Free shipping shows "free" even before the governorate, and a line says how much is missing (part 23.5). --}}
@php($count = count($review->shipments()))
<dl>
    <dt>{{ __('store.cart.products') }}</dt><dd><x-price :amount="\App\Support\Money::format($review->totalMinor)" /></dd>
    <dt>{{ __('store.cart.shipping') }}@if (! $checkout && $review->governorate()) ({{ \App\Support\Language::place($review->governorate()->name) }})@endif@if ($count > 1) <span class="small muted">({{ __('store.cart.shipments', ['n' => $count]) }})</span>@endif</dt>
    @if ($review->freeShipping())
        <dd class="free">{{ __('store.free_shipping.free') }}</dd>
    @elseif ($review->shippingKnown())
        <dd><x-price :amount="\App\Support\Money::format($review->shippingMinor())" /></dd>
    @else
        <dd class="small muted">{{ __($checkout ? 'store.cart.shipping_choose' : 'store.cart.shipping_later') }}</dd>
    @endif
    @if ($review->discountMinor() > 0)
        <dt>{{ __('store.coupon.line', ['code' => $review->coupon()]) }}</dt><dd class="disc">−<x-price :amount="\App\Support\Money::format($review->discountMinor())" /></dd>
    @endif
    <dt><strong>{{ __('store.cart.total') }}</strong></dt><dd><x-price :amount="\App\Support\Money::format($review->grandMinor())" /></dd>
    @if ($review->taxMinor() > 0)
        <dt class="small muted">{{ __('store.cart.tax_inside') }}</dt><dd class="small muted num">{{ \App\Support\Money::format($review->taxMinor()) }}</dd>
    @endif
</dl>
@if ($review->freeShipping())
    <p class="free-note reached">{{ __('store.free_shipping.reached') }}</p>
@elseif ($missing = $review->freeShippingMissingMinor())
    <p class="free-note">{!! __('store.free_shipping.missing', ['amount' => '<bdi class="num">'.e(\App\Support\Money::format($missing).' '.\App\Support\Currency::symbol()).'</bdi>']) !!}</p>
@endif
