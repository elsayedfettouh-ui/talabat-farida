@props(['amount'])
{{-- Shown without a currency symbol until the currency is decided (D-004). --}}
<span {{ $attributes->merge(['class' => 'price num']) }}>{{ $amount }}</span>
