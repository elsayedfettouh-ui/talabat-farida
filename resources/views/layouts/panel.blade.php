{{-- Simple page for /merchant and /admin: store colours and fonts, no store header (D-092).
     With $nav, the admin sidebar on the right; on phones it opens from a button (D-109). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ $area }} | {{ __('store.name') }}</title>
    <meta name="robots" content="noindex">
    <x-icons />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="panel">
    {{-- Keyboard users jump past the header and the menu (docs/18-panels-redesign.md, part 14, D-326). --}}
    <a class="skip" href="#main">{{ __('store.skip') }}</a>
    @if (\App\Content\Content::previewing())
        {{-- A draft from /admin/content, not saved yet (docs/15-pre-launch.md, part 13.3, D-338). --}}
        <div class="tools preview-draft" role="status"><div class="wrap"><span>{{ __('store.content.preview') }}</span></div></div>
    @endif
    <header class="ptop">
        <div class="wrap">
            @if ($nav ?? false)
                <button class="btn line pmenu" type="button" aria-expanded="false" aria-controls="pside" onclick="var s=document.getElementById('pside');var o=s.classList.toggle('open');this.setAttribute('aria-expanded',o)">{{ __('admin.nav.menu') }}</button>
            @endif
            <span class="logo"><img src="{{ asset('brand/mark.png') }}" alt="" width="55" height="32">{{ __('store.name') }}</span>
            <span class="parea">{{ $area }}</span>
            @if (($nav ?? false) === 'merchant' && ($me = auth('merchant')->user()))
                <span class="pwho">{{ $me->merchant->trade_name }} — {{ $me->name }}</span>
            @endif
            @if ($logout ?? null)
                {{-- The notifications bell of the signed-in area (docs/15-pre-launch.md, part 9.3). --}}
                @php($bell = request()->routeIs('admin.*') && auth('admin')->check() ? 'admin' : (request()->routeIs('merchant.*') && auth('merchant')->check() ? 'merchant' : null))
                <div class="pacts">
                    @if ($bell)
                        <livewire:notification-bell :area="$bell" />
                    @endif
                    <form method="post" action="{{ $logout }}">@csrf<button class="btn line" type="submit">{{ __('panel.logout') }}</button></form>
                </div>
            @endif
        </div>
    </header>
    @if ($nav ?? false)
        <div class="wrap pshell">
            <nav class="pside" id="pside" aria-label="{{ __('admin.nav.label') }}">
                <ul>
                    @if ($nav === 'merchant')
                        {{-- Only what this account may open (docs/13-merchant.md, part 3.9, D-120). --}}
                        @foreach ([
                            'home' => ['merchant.home', 'merchant.home', null],
                            'products' => ['merchant.products', 'merchant.products*', 'products'],
                            'orders' => ['merchant.orders', 'merchant.orders*', 'orders'],
                            'reports' => ['merchant.reports', 'merchant.reports', 'reports'],
                            'payouts' => ['merchant.payouts', 'merchant.payouts', 'reports'],
                            'store' => ['merchant.store', 'merchant.store*', 'store'],
                            'staff' => ['merchant.staff', 'merchant.staff*', 'primary'],
                            'account' => ['merchant.account', 'merchant.account', null],
                            'terms' => ['merchant.terms', 'merchant.terms', null],
                        ] as $key => [$name, $pattern, $need])
                            @if (! $need || \App\Http\Middleware\MerchantCan::allows(auth('merchant')->user(), $need))
                                <li><a href="{{ route($name) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ __('merchant.nav.'.$key) }}</a></li>
                            @endif
                        @endforeach
                    @else
                        @foreach ([
                            'home' => ['admin.home', 'admin.home'],
                            'merchants' => ['admin.merchants', 'admin.merchants*'],
                            'orders' => ['admin.orders', 'admin.orders*'],
                            'reports' => ['admin.reports', 'admin.reports'],
                            'payouts' => ['admin.payouts', 'admin.payouts*'],
                            'products' => ['admin.products', 'admin.products*'],
                            'stock_requests' => ['admin.stock-requests', 'admin.stock-requests'],
                            'categories' => ['admin.categories', 'admin.categories'],
                            'store' => ['admin.store.products', 'admin.store.*'],
                            'customers' => ['admin.customers', 'admin.customers*'],
                            'logs' => ['admin.logs', 'admin.logs'],
                            'shipping' => ['admin.shipping', 'admin.shipping'],
                            'settings' => ['admin.settings', 'admin.settings'],
                            'content' => ['admin.content', 'admin.content*'],
                            'import' => ['admin.import', 'admin.import'],
                        ] as $key => [$name, $pattern])
                            <li><a href="{{ route($name) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ __('admin.nav.'.$key) }}</a></li>
                        @endforeach
                    @endif
                </ul>
                {{-- On phones the header is one row, so the name and sign-out sit here (docs/18-panels-redesign.md, D-318). --}}
                @if ($logout ?? null)
                    <div class="pside-foot">
                        @if ($nav === 'merchant' && ($me = auth('merchant')->user()))
                            <span>{{ $me->merchant->trade_name }} — {{ $me->name }}</span>
                        @endif
                        <form method="post" action="{{ $logout }}">@csrf<button class="btn line" type="submit">{{ __('panel.logout') }}</button></form>
                    </div>
                @endif
            </nav>
            <main class="pbody" id="main" tabindex="-1">
                @yield('content')
            </main>
        </div>
    @else
        <main class="wrap pmain" id="main" tabindex="-1">
            @yield('content')
        </main>
    @endif
    <div class="toast" id="toast" role="status" aria-live="polite" @if (session('toast')) data-flash="{{ session('toast') }}" @endif></div>
</body>
</html>
