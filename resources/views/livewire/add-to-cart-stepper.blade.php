<div class="buyrow" x-data="{ n: 1, max: {{ (int) $product?->qty }} }">
    <div class="qty">
        <button type="button" x-on:click="n = Math.min(max, n + 1)" x-bind:disabled="n >= max" @disabled($product?->qty <= 1) aria-label="{{ __('store.product.more') }}">+</button>
        <span class="num" x-text="n" aria-live="polite">1</span>
        <button type="button" x-on:click="n = Math.max(1, n - 1)" x-bind:disabled="n <= 1" disabled aria-label="{{ __('store.product.less') }}">−</button>
    </div>
    <button class="btn hot" type="button" x-on:click="$wire.add(n)" wire:loading.attr="disabled">{{ __('store.card.add') }}</button>
</div>
