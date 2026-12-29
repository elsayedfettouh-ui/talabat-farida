@props(['product'])
@php($url = $product->url())
<article @class(['card', 'off' => ! $product->inStock() && ! $product->onRequest()])>
    <a class="pic" href="{{ $url }}" tabindex="-1" aria-hidden="true">
        {{-- The first real image, or the line drawing (docs/08-admin.md, part 7). Its alt is for image search;
             screen readers skip this link and read the name below (docs/05-storefront.md, part 9, D-527). --}}
        @if ($product->thumbs())
            <img src="{{ $product->thumbs()[0] }}" alt="{{ $product->name }}" loading="lazy">
        @else
            <x-art :name="$product->art" />
        @endif
        @unless ($product->inStock())
            <span class="flag">{{ __($product->onRequest() ? 'special.product.flag' : 'store.card.out') }}</span>
        @endunless
        {{-- Top left, beside the photo's corner (docs/15-pre-launch.md, part 44); the name carries the text for screen readers. --}}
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
    {{-- The cheapest variant in stock; "from" when the variants differ in price (D-138). The percent off sits beside the old price (part 44).
         A market price says so in words, as it is not a price before a discount (part 56, D-543). --}}
    <p class="cprice">@if ($product->variesInPrice())<small class="from">{{ __('store.card.from') }}</small> @endif<x-price :amount="$product->price" />@if ($product->comparePrice) <del class="was"><span @class(['sr' => ! $product->market, 'mkt' => $product->market])>{{ __($product->market ? 'store.market.price' : 'store.was') }}</span> <x-price :amount="$product->comparePrice" /></del>@endif @if ($product->discount)<span class="disc num"><span class="sr">{{ __($product->market ? 'store.market.off' : 'store.discount', ['n' => $product->discount]) }}</span><bdi dir="ltr" aria-hidden="true">-{{ $product->discount }}%</bdi></span>@endif</p>
    @if ($product->onRequest() && $product->id)
        {{-- The form is on the product page (docs/15-pre-launch.md, part 58.7, D-551). --}}
        <a class="btn" href="{{ $url }}#request" aria-label="{{ __('special.product.label', ['name' => $product->name]) }}">{{ __('special.product.button') }}</a>
    @elseif (! $product->inStock() && $product->id)
        {{-- The buyer asks on the product page (docs/15-pre-launch.md, part 48, D-533). --}}
        <a class="btn" href="{{ $url }}#notify" aria-label="{{ __('alerts.label', ['name' => $product->name]) }}">{{ __('alerts.button') }}</a>
    @elseif (! $product->inStock())
        <button class="btn" type="button" disabled aria-label="{{ __('store.card.out_label', ['name' => $product->name]) }}">{{ __('store.card.out') }}</button>
    @elseif ($product->hasChoices())
        <a class="btn" href="{{ $url }}" aria-label="{{ __('store.card.choose_label', ['name' => $product->name]) }}">{{ __('store.card.choose') }}</a>
    @else
        <livewire:add-to-cart :sku="$product->sku" :key="'add-'.$product->sku" />
    @endif
</article>
