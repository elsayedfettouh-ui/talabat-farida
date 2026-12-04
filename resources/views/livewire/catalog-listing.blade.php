<div>
    <div class="head">
        <div>
            <h1 style="font-size:clamp(26px,3vw,36px)">{{ $title }}</h1>
            <span class="muted" aria-live="polite">{{ __('store.listing.count', ['count' => count($products)]) }}</span>
        </div>
        <div class="sort">
            <label for="sort">{{ __('store.listing.sort') }}</label>
            <select class="input" id="sort" wire:model.live="sort">
                @foreach (['new', 'low', 'high'] as $option)
                    <option value="{{ $option }}">{{ __('store.listing.sorts.'.$option) }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="list">
        <details class="fd" wire:ignore.self>
            <summary>{{ __('store.listing.filters') }}</summary>
            <div class="filters">
                @if ($showCategories)
                    <div class="cf">
                        <h3>{{ __('store.listing.category') }}</h3>
                        @foreach ($categories as $cat)
                            <label class="check"><input type="checkbox" value="{{ $cat->slug }}" wire:model.live="cats"> {{ $cat->name }}</label>
                        @endforeach
                    </div>
                @endif
                <div>
                    <h3><label for="max">{{ __('store.listing.max_price') }} <span class="num">{{ $currentMax }}.00</span></label></h3>
                    <input type="range" id="max" min="{{ $low }}" max="{{ $high }}" step="5" value="{{ $currentMax }}" wire:model.live.debounce.200ms="max">
                </div>
                <label class="check"><input type="checkbox" wire:model.live="available"> {{ __('store.listing.available') }}</label>
            </div>
        </details>

        <div wire:loading.class="loading">
            @if (count($products))
                <x-product-grid :products="$products" />
            @else
                <x-empty>
                    <p>{{ __('store.listing.none') }}</p>
                    <button class="btn" type="button" wire:click="resetFilters">{{ __('store.listing.reset') }}</button>
                </x-empty>
            @endif
        </div>
    </div>
</div>
