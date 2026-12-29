{{-- Simple page for /merchant and /admin: store fonts, no store header (D-092).
     With $nav: the navy menu on the right, fixed on a computer and a drawer up to 1024px (docs/19-panels-redesign-2.md, part 4, D-368, D-374, D-375). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Language::dir() }}">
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
    @php $me = ($nav ?? false) === 'merchant' ? auth('merchant')->user() : null; @endphp
    @if ($nav ?? false)
        @php
            if ($nav === 'merchant') {
                // Only what this account may open (docs/13-merchant.md, part 3.9, D-120). Groups: docs/19-panels-redesign-2.md, part 6.
                $items = [
                    'home' => ['merchant.home', 'merchant.home', null, 'home'],
                    'orders' => ['merchant.orders', 'merchant.orders*', 'orders', 'orders'],
                    'products' => ['merchant.products', 'merchant.products*', 'products', 'box'],
                    'low_stock' => ['merchant.low-stock', 'merchant.low-stock', 'reports', 'alert'],
                    'reports' => ['merchant.reports', 'merchant.reports', 'reports', 'chart'],
                    'payouts' => ['merchant.payouts', 'merchant.payouts', 'reports', 'wallet'],
                    'store' => ['merchant.store', 'merchant.store*', 'store', 'store'],
                    'shipping' => ['merchant.shipping', 'merchant.shipping', 'store', 'truck'],
                    'staff' => ['merchant.staff', 'merchant.staff*', 'primary', 'users'],
                    'account' => ['merchant.account', 'merchant.account', null, 'user'],
                    'terms' => ['merchant.terms', 'merchant.terms', null, 'file'],
                ];
                $groups = [
                    '' => ['home', 'orders', 'products', 'low_stock'],
                    'money' => ['reports', 'payouts'],
                    'store' => ['store', 'shipping', 'staff'],
                ];
                $end = ['account', 'terms'];
                $allowed = fn ($key) => ! $items[$key][2] || \App\Http\Middleware\MerchantCan::allows($me, $items[$key][2]);
            } else {
                // Only what this account may open (docs/08-admin.md, part 6.1, D-509).
                $items = [
                    'home' => ['admin.home', 'admin.home', null, 'home'],
                    'orders' => ['admin.orders', 'admin.orders*', 'orders', 'orders'],
                    'requests' => ['admin.requests', 'admin.requests*', 'orders', 'truck'],
                    'merchants' => ['admin.merchants', 'admin.merchants*', 'review', 'store'],
                    'products' => ['admin.products', 'admin.products*', 'review', 'review'],
                    'stock_requests' => ['admin.stock-requests', 'admin.stock-requests', 'review', 'transfer'],
                    'returns' => ['admin.returns', 'admin.returns', 'orders', 'orders'],
                    'ratings' => ['admin.ratings', 'admin.ratings', 'review', 'review'],
                    'store' => ['admin.store.products', 'admin.store.*', 'store', 'tag'],
                    'categories' => ['admin.categories', 'admin.categories', 'store', 'grid'],
                    'low_stock' => ['admin.low-stock', 'admin.low-stock', 'store', 'alert'],
                    'import' => ['admin.import', 'admin.import', 'store', 'upload'],
                    'reports' => ['admin.reports', 'admin.reports', 'money', 'chart'],
                    'payouts' => ['admin.payouts', 'admin.payouts*', 'money', 'wallet'],
                    'coupons' => ['admin.coupons', 'admin.coupons', 'shop', 'tag'],
                    'customers' => ['admin.customers', 'admin.customers*', 'customers', 'users'],
                    'stock_alerts' => ['admin.stock-alerts', 'admin.stock-alerts', 'customers', 'clock'],
                    'shipping' => ['admin.shipping', 'admin.shipping', 'shop', 'truck'],
                    'content' => ['admin.content', 'admin.content*', 'shop', 'text'],
                    'settings' => ['admin.settings', 'admin.settings', 'primary', 'sliders'],
                    'staff' => ['admin.staff', 'admin.staff*', 'primary', 'user'],
                    'logs' => ['admin.logs', 'admin.logs', 'primary', 'clock'],
                    'trash' => ['admin.trash', 'admin.trash', 'primary', 'trash'],
                ];
                $groups = [
                    '' => ['home', 'orders', 'requests'],
                    'review' => ['merchants', 'products', 'stock_requests', 'returns', 'ratings'],
                    'ours' => ['store', 'categories', 'low_stock', 'import'],
                    'money' => ['reports', 'payouts', 'coupons'],
                    ' ' => ['customers', 'stock_alerts'],
                    'settings' => ['shipping', 'content', 'settings', 'staff', 'logs', 'trash'],
                ];
                $end = [];
                $allowed = fn ($key) => ! $items[$key][2] || \App\Http\Middleware\AdminCan::may($items[$key][2]);
            }
            $lang = $nav === 'merchant' ? 'merchant' : 'admin';
        @endphp
        <x-unsaved-edits />
        <div class="pshell">
            <nav class="pside" id="pside" aria-label="{{ __('admin.nav.label') }}">
                <div class="pside-head">
                    <span class="logo"><img src="{{ asset('brand/mark-light.png') }}" alt="" width="55" height="32"><span>{{ __('store.name') }}</span></span>
                    <span class="pside-area">{{ $area }}</span>
                    <button class="pside-close" type="button" data-drawer-close aria-label="{{ __('admin.nav.close') }}"><x-panel-icon name="close" /></button>
                </div>
                <div class="pside-scroll">
                    @foreach ($groups as $group => $keys)
                        @php $shown = array_values(array_filter($keys, $allowed)); @endphp
                        @continue($shown === [])
                        @if (trim($group) !== '')
                            <p class="pside-group" id="pg-{{ $group }}">{{ __($lang.'.nav.groups.'.$group) }}</p>
                        @endif
                        <ul @if (trim($group) !== '') aria-labelledby="pg-{{ $group }}" @endif>
                            @foreach ($shown as $key)
                                <li><a href="{{ route($items[$key][0]) }}" @if (request()->routeIs($items[$key][1])) aria-current="page" @endif><x-panel-icon :name="$items[$key][3]" /><span>{{ __($lang.'.nav.'.$key) }}</span></a></li>
                            @endforeach
                        </ul>
                    @endforeach
                </div>
                @if (array_filter($end, $allowed))
                    <ul class="pside-end">
                        @foreach (array_filter($end, $allowed) as $key)
                            <li><a href="{{ route($items[$key][0]) }}" @if (request()->routeIs($items[$key][1])) aria-current="page" @endif><x-panel-icon :name="$items[$key][3]" /><span>{{ __($lang.'.nav.'.$key) }}</span></a></li>
                        @endforeach
                    </ul>
                @endif
                {{-- Up to 1024px the header has no room, so the name and sign-out sit here (D-318). --}}
                @if ($logout ?? null)
                    <div class="pside-foot">
                        @if ($me)
                            <span>{{ $me->merchant->trade_name }} — {{ $me->name }}</span>
                        @endif
                        <form method="post" action="{{ $logout }}">@csrf<button class="btn line" type="submit" data-confirm="{{ __('confirm.logout') }}" data-confirm-yes="{{ __('confirm.logout_yes') }}">{{ __('panel.logout') }}</button></form>
                    </div>
                @endif
            </nav>
            <div class="pside-backdrop" data-drawer-close></div>
            <div class="pcol">
                @include('layouts.partials.panel-top', ['menu' => true])
                <main class="pbody" id="main" tabindex="-1">
                    @yield('content')
                </main>
            </div>
        </div>
    @else
        @include('layouts.partials.panel-top', ['menu' => false])
        <main class="wrap pmain" id="main" tabindex="-1">
            @yield('content')
        </main>
    @endif
    <x-confirm-box />
    <div class="toast" id="toast" role="status" aria-live="polite" @if (session('toast')) data-flash="{{ session('toast') }}" @endif></div>
</body>
</html>
