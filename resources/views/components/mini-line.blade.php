@props(['name', 'art' => null, 'qty', 'total'])
<div class="mini">
    <div class="pic"><x-art :name="$art" /></div>
    <div>{{ $name }}<br><span class="small muted">{{ __('store.checkout.qty') }} <bdi class="num">{{ $qty }}</bdi></span></div>
    <x-price :amount="$total" />
</div>
