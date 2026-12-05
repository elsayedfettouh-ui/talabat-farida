@props(['product'])
@php($url = url('/products/'.$product->sku))
<article @class(['card', 'off' => ! $product->inStock()])>
    <a class="pic" href="{{ $url }}" tabindex="-1" aria-hidden="true">
        {{-- The first real image, or the line drawing (docs/08-admin.md, part 7). --}}
        @if ($product->images)
            <img src="{{ $product->images[0] }}" alt="" loading="lazy">
        @else
            <x-art :name="$product->art" />
        @endif
        @unless ($product->inStock())
            <span class="flag">{{ __('store.card.out') }}</span>
        @endunless
    </a>
    <h3><a href="{{ $url }}">{{ $product->name }}</a></h3>
    <x-price :amount="$product->price" />
    @if ($product->inStock())
        <livewire:add-to-cart :sku="$product->sku" :key="'add-'.$product->sku" />
    @else
        <button class="btn" type="button" disabled aria-label="{{ __('store.card.out_label', ['name' => $product->name]) }}">{{ __('store.card.out') }}</button>
    @endif
</article>
