{{-- Quantity and add button on the product page; follows the variant picked there (sel), if any.
     On phones a bar with the price and the button stays at the bottom while these are off screen,
     unless the cookie bar is open (docs/15-pre-launch.md, part 25; D-431 to D-436). --}}
<div class="buyrow"
    x-data="{
        n: 1,
        away: false,
        consent: document.body.classList.contains('consent-open'),
        get max() { return typeof sel !== 'undefined' ? (sel ? sel.qty : 0) : {{ (int) $product?->qty }} },
        get pending() { return typeof sel !== 'undefined' && ! sel },
        get shown() { return this.away && ! this.consent && (this.pending || this.max > 0) },
        barAdd() {
            if (! this.pending) { return $wire.add(1, typeof sel !== 'undefined' && sel ? sel.sku : null) }
            const sets = [...document.querySelectorAll('.vpick')];
            const open = sets.find(s => ! s.querySelector('.chip[aria-pressed=true]')) ?? sets[0];
            open?.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            (open?.querySelector('.chip:not([disabled])') ?? document.querySelector('.vpick .chip:not([disabled])'))?.focus({ preventScroll: true });
        },
    }"
    x-init="
        new IntersectionObserver(([e]) => away = ! e.isIntersecting).observe($refs.row);
        new MutationObserver(() => consent = document.body.classList.contains('consent-open')).observe(document.body, { attributes: true, attributeFilter: ['class'] });
    "
    x-effect="if (n > max) n = Math.max(1, max); document.body.classList.toggle('buybar-open', shown)">
    <div class="buyrow-in" x-ref="row">
        <div class="qty">
            <button type="button" x-on:click="n = Math.min(max, n + 1)" x-bind:disabled="n >= max" @disabled($product?->qty <= 1) aria-label="{{ __('store.product.more') }}">+</button>
            <span class="num" x-text="n" aria-live="polite">1</span>
            <button type="button" x-on:click="n = Math.max(1, n - 1)" x-bind:disabled="n <= 1" disabled aria-label="{{ __('store.product.less') }}">−</button>
        </div>
        <button class="btn hot" type="button" x-on:click="$wire.add(n, typeof sel !== 'undefined' && sel ? sel.sku : null)" x-bind:disabled="max < 1" wire:loading.attr="disabled"
            x-text="max < 1 ? @js(__('store.card.out')) : @js(__('store.card.add'))">{{ __('store.card.add') }}</button>
    </div>

    <div class="buybar" x-bind:class="{ on: shown }" wire:ignore.self>
        <span class="price num"><span x-text="typeof sel !== 'undefined' ? (sel ? sel.price : '—') : @js($product?->price)">{{ $product?->price }}</span> <small class="cur">{{ \App\Support\Currency::symbol() }}</small></span>
        <button class="btn hot" type="button" x-on:click="barAdd()" x-bind:disabled="! pending && max < 1" wire:loading.attr="disabled"
            x-text="! pending && max < 1 ? @js(__('store.card.out')) : @js(__('store.card.add'))">{{ __('store.card.add') }}</button>
    </div>
</div>
