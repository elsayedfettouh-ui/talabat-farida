@props(['name', 'art' => null, 'images' => [], 'label' => null, 'qty', 'total'])
<div class="mini">
    <div class="pic"><x-store-thumb :images="$images" :art="$art" /></div>
    <div>{{ $name }}@if ($label)<br><span class="small muted">{{ $label }}</span>@endif<br><span class="small muted">{{ __('store.checkout.qty') }} <bdi class="num">{{ $qty }}</bdi></span></div>
    <x-price :amount="$total" />
</div>
