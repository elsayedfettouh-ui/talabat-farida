@props(['product'])
@php($url = url('/products/'.$product->sku))
<article @class(['card', 'off' => ! $product->inStock()])>
    <a class="pic" href="{{ $url }}" tabindex="-1" aria-hidden="true">
        <x-art :name="$product->art" />
        @unless ($product->inStock())
            <span class="flag">{{ __('store.card.out') }}</span>
        @endunless
    </a>
    <h3><a href="{{ $url }}">{{ $product->name }}</a></h3>
    <x-price :amount="$product->price" />
    @if ($product->inStock())
        <button class="btn" type="button" data-add="{{ $product->sku }}" aria-label="{{ __('store.card.add_label', ['name' => $product->name]) }}">{{ __('store.card.add') }}</button>
    @else
        <button class="btn" type="button" disabled aria-label="{{ __('store.card.out_label', ['name' => $product->name]) }}">{{ __('store.card.out') }}</button>
    @endif
</article>
