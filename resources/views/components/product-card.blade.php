@props(['product'])
@php($url = $product->url())
<article @class(['card', 'off' => ! $product->inStock()])>
    <a class="pic" href="{{ $url }}" tabindex="-1" aria-hidden="true">
        {{-- The first real image, or the line drawing (docs/08-admin.md, part 7). --}}
        @if ($product->thumbs())
            <img src="{{ $product->thumbs()[0] }}" alt="" loading="lazy">
        @else
            <x-art :name="$product->art" />
        @endif
        @unless ($product->inStock())
            <span class="flag">{{ __('store.card.out') }}</span>
        @endunless
        @if ($product->discount)
            <span class="disc num">{{ __('store.discount', ['n' => $product->discount]) }}</span>
        @endif
        {{-- Bottom left of the picture (docs/15-pre-launch.md, part 35.4); the name carries the text for screen readers. --}}
        @if ($product->fromGulf)
            <x-gulf-badge class="cgulf" />
        @endif
    </a>
    @if ($product->id)
        <x-wish :id="$product->id" :name="$product->name" />
    @endif
    <h3><a href="{{ $url }}">{{ $product->name }}</a>@if ($product->fromGulf)<span class="sr"> ({{ __('store.gulf') }})</span>@endif</h3>
    @if ($product->ratingCount)
        <x-stars class="crate" :value="$product->ratingTenths" :count="$product->ratingCount" />
    @endif
    {{-- The cheapest variant in stock; "from" when the variants differ in price (D-138). --}}
    <p class="cprice">@if ($product->variesInPrice())<small class="from">{{ __('store.card.from') }}</small> @endif<x-price :amount="$product->price" />@if ($product->comparePrice) <del class="was"><span class="sr">{{ __('store.was') }}</span><x-price :amount="$product->comparePrice" /></del>@endif</p>
    @if (! $product->inStock())
        <button class="btn" type="button" disabled aria-label="{{ __('store.card.out_label', ['name' => $product->name]) }}">{{ __('store.card.out') }}</button>
    @elseif ($product->hasChoices())
        <a class="btn" href="{{ $url }}" aria-label="{{ __('store.card.choose_label', ['name' => $product->name]) }}">{{ __('store.card.choose') }}</a>
    @else
        <livewire:add-to-cart :sku="$product->sku" :key="'add-'.$product->sku" />
    @endif
</article>
