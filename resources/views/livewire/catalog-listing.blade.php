{{-- Filters are on when a category box, the in-stock box or a lower top price is set (D-305). --}}
@php($filtered = $cats || $available || ($max !== null && $max < $high))
<div>
    <div class="head">
        <div>
            <h1 class="list-title">{{ $title }}</h1>
            <span class="muted" aria-live="polite">{{ __('store.listing.count', ['count' => count($products)]) }}</span>
        </div>
        @if (count($products))
        <div class="sort">
            <label for="sort">{{ __('store.listing.sort') }}</label>
            <select class="input" id="sort" wire:model.live="sort">
                {{-- The first sort is the page default, sent as empty so the link has no sort (D-345). --}}
                @foreach ($sorts as $option)
                    <option value="{{ $loop->first ? '' : $option }}">{{ __('store.listing.sorts.'.$option) }}</option>
                @endforeach
            </select>
        </div>
        @endif
    </div>

    <div class="list">
        <details class="fd" wire:ignore.self>
            <summary>{{ __('store.listing.filters') }}</summary>
            <div class="filters">
                @if ($showCategories)
                    <div class="cf">
                        <h2>{{ __('store.listing.category') }}</h2>
                        @foreach ($categories as $cat)
                            <label class="check"><input type="checkbox" value="{{ $cat->slug }}" wire:model.live="cats"> {{ $cat->name }}</label>
                        @endforeach
                    </div>
                @endif
                <div>
                    <h2><label for="max">{{ __('store.listing.max_price') }} <span class="num">{{ $currentMax }}.00</span></label></h2>
                    <input type="range" id="max" min="{{ $low }}" max="{{ $high }}" step="5" value="{{ $currentMax }}" wire:model.live.debounce.200ms="max">
                </div>
                <label class="check"><input type="checkbox" wire:model.live="available"> {{ __('store.listing.available') }}</label>
            </div>
        </details>

        <div wire:loading.class="loading">
            @if (count($products))
                {{-- Keeps the heading order h1, h2, then the h3 of each card (docs/17-redesign.md, part 14, D-308). --}}
                <h2 class="sr">{{ __('store.orders.products') }}</h2>
                <x-product-grid :products="$products" />
            @else
                <x-empty>
                    @if ($query !== null)
                        <p>{{ __('store.listing.none_search', ['q' => $query]) }}</p>
                        <p class="muted">{{ __('store.listing.try_other') }}</p>
                        <nav class="chips" aria-label="{{ __('store.listing.category') }}">
                            @foreach ($categories as $cat)
                                <a href="{{ url('/c/'.$cat->slug) }}">{{ $cat->name }}</a>
                            @endforeach
                        </nav>
                        {{-- The store can bring it (docs/15-pre-launch.md, part 58); the words searched for go with the link. --}}
                        <p>{{ __('special.search') }}</p>
                        <x-button :href="route('request', ['item' => \Illuminate\Support\Str::limit($query, 100, '')])">{{ __('special.search_button') }}</x-button>
                    @else
                        <p>{{ __('store.listing.none') }}</p>
                    @endif
                    @if ($filtered)
                        <button class="btn" type="button" wire:click="resetFilters">{{ __('store.listing.reset') }}</button>
                    @endif
                </x-empty>
            @endif
        </div>
    </div>
</div>
