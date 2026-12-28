<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Language::dir() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') | {{ __('store.name') }}@else{{ __('store.name') }} | {{ __('store.tagline') }}@endif</title>
    @hasSection('description')<meta name="description" content="@yield('description')">@endif
    @if (! app()->isProduction() || View::hasSection('noindex'))<meta name="robots" content="noindex">@endif
    @unless (View::hasSection('noindex'))
        <link rel="canonical" href="{{ url()->current() }}">
        {{-- The same page in both languages, for search engines (docs/15-pre-launch.md, part 54). --}}
        @foreach (['ar' => 'ar', 'en' => 'en', 'x-default' => 'ar'] as $for => $language)
            <link rel="alternate" hreflang="{{ $for }}" href="{{ \App\Support\Language::current($language) }}">
        @endforeach
    @endunless
    <x-icons />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="store">
    @if (app()->isLocal())
        <div class="tools"><div class="wrap"><span>{{ __('store.preview_notice') }}</span></div></div>
    @endif
    @if (\App\Content\Content::previewing())
        {{-- A draft from /admin/content, not saved yet (docs/15-pre-launch.md, part 13.3, D-338). --}}
        <div class="tools preview-draft" role="status"><div class="wrap"><span>{{ __('store.content.preview') }}</span></div></div>
    @endif
    @if ($freeFrom = \App\Orders\FreeShipping::stored())
        {{-- Free shipping above an amount, on every store page (docs/15-pre-launch.md, part 23.5, D-421). --}}
        <div class="tools promo"><div class="wrap"><span>{{ __('store.free_shipping.banner') }} <bdi class="num">{{ \App\Support\Money::fromStored($freeFrom) }} {{ \App\Support\Currency::symbol() }}</bdi></span></div></div>
    @endif
    <x-header />
    {{-- Under the header, so on the home page it sits right above the banner (D-532). --}}
    <x-ticker />
    @yield('content')
    <x-footer />
    @unless (View::hasSection('no_whatsapp'))
        {{-- Not on checkout and the error page (D-382). The product page sets $whatsappText (D-384). --}}
        <x-whatsapp-float :text="$whatsappText ?? null" />
    @endunless
    @php($tracking = \App\Support\Tracking::config(request()))
    @if ($tracking)
        {{-- Meta Pixel and Google Analytics, loaded by tracking.js only after the buyer agrees (docs/15-pre-launch.md, part 22). --}}
        <script type="application/json" id="tf-tracking">@json($tracking)</script>
        <x-consent-bar :open="$tracking['choice'] === null" />
    @endif
    <x-confirm-box />
    <div class="toast" id="toast" role="status" aria-live="polite" @if (session('toast')) data-flash="{{ session('toast') }}" @endif></div>
</body>
</html>
