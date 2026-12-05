{{-- Simple page for /merchant and /admin: store colours and fonts, no store header (D-092).
     With $nav, the admin sidebar on the right; on phones it opens from a button (D-109). --}}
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
            @if ($nav ?? false)
                <button class="btn line pmenu" type="button" aria-expanded="false" aria-controls="pside" onclick="var s=document.getElementById('pside');var o=s.classList.toggle('open');this.setAttribute('aria-expanded',o)">{{ __('admin.nav.menu') }}</button>
            @endif
            <span class="logo">{{ __('store.name') }}</span>
            <span class="parea">{{ $area }}</span>
            @if ($logout ?? null)
                <form method="post" action="{{ $logout }}">@csrf<button class="btn line" type="submit">{{ __('panel.logout') }}</button></form>
            @endif
        </div>
    </header>
    @if ($nav ?? false)
        <div class="wrap pshell">
            <nav class="pside" id="pside" aria-label="{{ __('admin.nav.label') }}">
                <ul>
                    @foreach ([
                        'home' => ['admin.home', 'admin.home'],
                        'merchants' => ['admin.merchants', 'admin.merchants*'],
                        'products' => ['admin.products', 'admin.products*'],
                        'categories' => ['admin.categories', 'admin.categories'],
                        'store' => ['admin.store.products', 'admin.store.*'],
                        'customers' => ['admin.customers', 'admin.customers*'],
                        'logs' => ['admin.logs', 'admin.logs'],
                        'settings' => ['admin.settings', 'admin.settings'],
                    ] as $key => [$name, $pattern])
                        <li><a href="{{ route($name) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ __('admin.nav.'.$key) }}</a></li>
                    @endforeach
                </ul>
            </nav>
            <main class="pbody">
                @yield('content')
            </main>
        </div>
    @else
        <main class="wrap pmain">
            @yield('content')
        </main>
    @endif
    <div class="toast" id="toast" role="status" aria-live="polite" @if (session('toast')) data-flash="{{ session('toast') }}" @endif></div>
</body>
</html>
