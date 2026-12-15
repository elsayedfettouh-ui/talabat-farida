@props(['path' => null, 'art' => 'basket', 'alt' => ''])
{{-- Small product picture in the panel: the real image, or its line drawing. --}}
@php($url = \App\Support\ProductPicture::smallUrl($path))
<span {{ $attributes->merge(['class' => 'pthumb']) }}>
    @if ($url)
        <img src="{{ $url }}" alt="{{ $alt }}" loading="lazy">
    @else
        <x-art :name="\App\Support\ProductPicture::art($path) ?? $art" />
    @endif
</span>
