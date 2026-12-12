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
                            'import' => ['admin.import', 'admin.import'],
                        ] as $key => [$name, $pattern])
                            <li><a href="{{ route($name) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ __('admin.nav.'.$key) }}</a></li>
                        @endforeach
                    @endif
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
