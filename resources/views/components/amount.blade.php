@props(['stored'])
{{-- A stored amount (three decimals, D-077) shown with the currency's decimals and symbol. Below zero gets a minus sign (payouts). --}}
@php($negative = str_starts_with((string) $stored, '-'))
@if ($negative)<span aria-hidden="true">−</span><span class="sr">{{ __('payments.payouts.minus') }}</span>@endif<x-price {{ $attributes }} :amount="\App\Support\Money::fromStored($negative ? substr((string) $stored, 1) : (string) $stored)" />
