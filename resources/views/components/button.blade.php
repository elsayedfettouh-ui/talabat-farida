@props(['href' => null, 'variant' => null])
@php($class = trim('btn '.($variant ?? '')))
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['class' => $class, 'type' => 'button']) }}>{{ $slot }}</button>
@endif
