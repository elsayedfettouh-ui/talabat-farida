@props(['stored'])
{{-- A stored amount (three decimals, D-077) shown with the currency's decimals and symbol. --}}
<x-price {{ $attributes }} :amount="\App\Support\Money::fromStored($stored)" />
