{{-- Simple page for /merchant and /admin: store colours and fonts, no store header (D-092). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ $area }} | {{ __('store.name') }}</title>
    <meta name="robots" content="noindex">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="panel">
    <header class="ptop">
        <div class="wrap">
            <span class="logo">{{ __('store.name') }}</span>
            <span class="parea">{{ $area }}</span>
            @if ($logout ?? null)
                <form method="post" action="{{ $logout }}">@csrf<button class="btn line" type="submit">{{ __('panel.logout') }}</button></form>
            @endif
        </div>
    </header>
    <main class="wrap pmain">
        @yield('content')
    </main>
    <div class="toast" id="toast" role="status" aria-live="polite" @if (session('toast')) data-flash="{{ session('toast') }}" @endif></div>
</body>
</html>
