{{-- Simple page for /merchant and /admin: store fonts, no store header (D-092).
     With $nav: the navy menu on the right, fixed on a computer and a drawer up to 1024px (docs/19-panels-redesign-2.md, part 4, D-368, D-374, D-375). --}}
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
                    'staff' => ['merchant.staff', 'merchant.staff*', 'primary', 'users'],
                    'account' => ['merchant.account', 'merchant.account', null, 'user'],
                    'terms' => ['merchant.terms', 'merchant.terms', null, 'file'],
                ];
                $groups = [
                    '' => ['home', 'orders', 'products', 'low_stock'],
                    'money' => ['reports', 'payouts'],
                    'store' => ['store', 'staff'],
                ];
                $end = ['account', 'terms'];
                $allowed = fn ($key) => ! $items[$key][2] || \App\Http\Middleware\MerchantCan::allows($me, $items[$key][2]);
            } else {
                $items = [
                    'home' => ['admin.home', 'admin.home', null, 'home'],
                    'orders' => ['admin.orders', 'admin.orders*', null, 'orders'],
                    'merchants' => ['admin.merchants', 'admin.merchants*', null, 'store'],
                    'products' => ['admin.products', 'admin.products*', null, 'review'],
                    'stock_requests' => ['admin.stock-requests', 'admin.stock-requests', null, 'transfer'],
                    'returns' => ['admin.returns', 'admin.returns', null, 'orders'],
                    'ratings' => ['admin.ratings', 'admin.ratings', null, 'review'],
                    'store' => ['admin.store.products', 'admin.store.*', null, 'tag'],
                    'categories' => ['admin.categories', 'admin.categories', null, 'grid'],
                    'low_stock' => ['admin.low-stock', 'admin.low-stock', null, 'alert'],
                    'import' => ['admin.import', 'admin.import', null, 'upload'],
                    'reports' => ['admin.reports', 'admin.reports', null, 'chart'],
                    'payouts' => ['admin.payouts', 'admin.payouts*', null, 'wallet'],
                    'coupons' => ['admin.coupons', 'admin.coupons', null, 'tag'],
                    'customers' => ['admin.customers', 'admin.customers*', null, 'users'],
                    'shipping' => ['admin.shipping', 'admin.shipping', null, 'truck'],
                    'content' => ['admin.content', 'admin.content*', null, 'text'],
                    'settings' => ['admin.settings', 'admin.settings', null, 'sliders'],
                    'logs' => ['admin.logs', 'admin.logs', null, 'clock'],
                    'trash' => ['admin.trash', 'admin.trash', null, 'trash'],
                ];
                $groups = [
                    '' => ['home', 'orders'],
                    'review' => ['merchants', 'products', 'stock_requests', 'returns', 'ratings'],
                    'ours' => ['store', 'categories', 'low_stock', 'import'],
                    'money' => ['reports', 'payouts', 'coupons'],
                    ' ' => ['customers'],
                    'settings' => ['shipping', 'content', 'settings', 'logs', 'trash'],
                ];
                $end = [];
                $allowed = fn ($key) => true;
            }
            $lang = $nav === 'merchant' ? 'merchant' : 'admin';
        @endphp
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
