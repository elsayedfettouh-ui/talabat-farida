@props(['footer' => false])
{{-- The logo without words, with the name beside it (docs/05-storefront.md, part 11, D-211);
     the light copy on the navy footer (D-212). --}}
<a class="logo" href="{{ route('home') }}" aria-label="{{ __('store.name') }}">
    <img src="{{ asset($footer ? 'brand/mark-light.png' : 'brand/mark.png') }}" alt="" width="69" height="40">
    <span>@if (\App\Support\Language::english())Talabat <b>Farida</b>@else طلبات <b>فريدة</b>@endif</span>
</a>
