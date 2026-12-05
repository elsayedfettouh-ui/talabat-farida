@props(['images' => [], 'art' => null])
{{-- Store picture: the first real image, or the line drawing (docs/08-admin.md, part 7). --}}
@if ($images)
    <img src="{{ $images[0] }}" alt="" loading="lazy">
@else
    <x-art :name="$art" />
@endif
