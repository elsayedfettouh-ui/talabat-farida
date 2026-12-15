{{-- A link line to one of the store pages (D-339). --}}
@props(['to'])
<p class="content-link"><a class="link" href="{{ route(\App\Content\Content::LINKS[$to]) }}">{{ __('store.content.links.'.$to) }}</a></p>
