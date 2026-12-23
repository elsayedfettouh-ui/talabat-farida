<div>
    @if ($review->notices)
        <div class="note" role="status" style="margin-block-end:16px">
            @foreach ($review->notices as $notice)
                <p>{{ $notice }}</p>
            @endforeach
        </div>
    @endif

    @if ($review->isEmpty())
        <x-empty art="basket">
            <p>{{ __('store.cart.empty') }}</p>
            <x-button :href="url('/products')">{{ __('store.cart.browse') }}</x-button>
        </x-empty>
    @else
        <div class="cart">
            <div>
                @foreach ($review->lines as $line)
                    @php($p = $line->product)
                    <div class="line-item" wire:key="line-{{ $p->sku }}">
                        <a class="pic" href="{{ $p->url() }}?sku={{ urlencode($p->sku) }}" tabindex="-1" aria-hidden="true"><x-store-thumb :images="$p->thumbs()" :art="$p->art" /></a>
                        <div>
                            <h3 style="font-size:16px"><a href="{{ $p->url() }}?sku={{ urlencode($p->sku) }}">{{ $p->name }}</a></h3>
                            @if ($p->variantLabel)<p class="small muted">{{ $p->variantLabel }}</p>@endif
                            @unless ($line->available())
                                <p class="stock no">{{ __('store.card.out') }}</p>
                            @endunless
                            <button class="rm" type="button" wire:click="remove(@js($p->sku))" wire:loading.attr="disabled" aria-label="{{ __('store.cart.remove_label', ['name' => $p->name]) }}">{{ __('store.cart.remove') }}</button>
                        </div>
                        @if ($line->available())
                            <div class="qty">
                                <button type="button" wire:click="increment(@js($p->sku))" wire:loading.attr="disabled" @disabled(! $line->canAddMore()) aria-label="{{ __('store.cart.more', ['name' => $p->name]) }}">+</button>
                                <span class="num">{{ $line->qty }}</span>
                                <button type="button" wire:click="decrement(@js($p->sku))" wire:loading.attr="disabled" aria-label="{{ __('store.cart.less', ['name' => $p->name]) }}">−</button>
                            </div>
                            <x-price :amount="\App\Support\Money::format($line->totalMinor())" />
                        @else
                            <span></span>
                            <span></span>
                        @endif
                    </div>
                @endforeach
            </div>
            <aside class="sumbox">
                <h2 style="font-size:20px">{{ __('store.cart.summary') }}</h2>
                <x-cart-sums :review="$review" />
                @if ($message = $review->undeliveredMessage())
                    <p class="error" role="alert">{{ $message }}</p>
                @endif
                @if ($review->blocked)
                    <button class="btn hot" type="button" disabled>{{ __('store.cart.checkout') }}</button>
                    <p class="small muted" style="margin-block-start:8px">{{ __('store.cart.blocked') }}</p>
                @else
                    <a class="btn hot" href="{{ url('/checkout') }}">{{ __('store.cart.checkout') }}</a>
                @endif
            </aside>
        </div>
    @endif
</div>
