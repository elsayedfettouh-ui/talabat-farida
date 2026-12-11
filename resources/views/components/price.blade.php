@props(['amount'])
{{-- Amount with the store currency symbol (D-096), e.g. "149.00 ج.م". --}}
<span {{ $attributes->merge(['class' => 'price num']) }}>{{ $amount }} <small class="cur">{{ \App\Support\Currency::symbol() }}</small></span>
