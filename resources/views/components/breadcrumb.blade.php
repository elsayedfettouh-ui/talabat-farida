@props(['items' => []])
{{-- $items: list of [label, url|null]. The last item is the current page. --}}
<nav class="crumb" aria-label="{{ __('store.crumb.label') }}">
    <a href="{{ route('home') }}">{{ __('store.crumb.home') }}</a>
    @foreach ($items as [$label, $url])
        / @if ($url)<a href="{{ $url }}">{{ $label }}</a>@else<span aria-current="page">{{ $label }}</span>@endif
    @endforeach
</nav>
