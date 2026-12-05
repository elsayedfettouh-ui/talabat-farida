{{-- Quantity and add button on the product page; follows the variant picked there (sel), if any. --}}
<div class="buyrow" x-data="{ n: 1, get max() { return typeof sel !== 'undefined' ? (sel ? sel.qty : 0) : {{ (int) $product?->qty }} } }" x-effect="if (n > max) n = Math.max(1, max)">
    <div class="qty">
        <button type="button" x-on:click="n = Math.min(max, n + 1)" x-bind:disabled="n >= max" @disabled($product?->qty <= 1) aria-label="{{ __('store.product.more') }}">+</button>
        <span class="num" x-text="n" aria-live="polite">1</span>
        <button type="button" x-on:click="n = Math.max(1, n - 1)" x-bind:disabled="n <= 1" disabled aria-label="{{ __('store.product.less') }}">−</button>
    </div>
    <button class="btn hot" type="button" x-on:click="$wire.add(n, typeof sel !== 'undefined' && sel ? sel.sku : null)" x-bind:disabled="max < 1" wire:loading.attr="disabled"
        x-text="max < 1 ? @js(__('store.card.out')) : @js(__('store.card.add'))">{{ __('store.card.add') }}</button>
</div>
