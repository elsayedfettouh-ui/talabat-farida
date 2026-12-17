{{-- The panel header (docs/19-panels-redesign-2.md, part 4): white and fixed at the top. With the menu, the mark shows up to 1024px only, since the menu carries the logo on a computer. --}}
<header class="ptop">
    <div class="wrap">
        @if ($menu)
            <button class="pmenu" type="button" aria-expanded="false" aria-controls="pside" data-drawer-open><x-panel-icon name="menu" /><span class="sr">{{ __('admin.nav.menu') }}</span></button>
        @endif
        <span class="logo"><img src="{{ asset('brand/mark.png') }}" alt="" width="55" height="32"><span>{{ __('store.name') }}</span></span>
        <span class="parea">{{ $area }}</span>
        @if ($me ?? null)
            <span class="pwho">{{ $me->merchant->trade_name }} — {{ $me->name }}</span>
        @endif
        @if ($logout ?? null)
            {{-- The notifications bell of the signed-in area (docs/15-pre-launch.md, part 9.3). --}}
            @php($bell = request()->routeIs('admin.*') && auth('admin')->check() ? 'admin' : (request()->routeIs('merchant.*') && auth('merchant')->check() ? 'merchant' : null))
            <div class="pacts">
                @if ($bell)
                    <livewire:notification-bell :area="$bell" />
                @endif
                <form method="post" action="{{ $logout }}">@csrf<button class="btn line" type="submit" data-confirm="{{ __('confirm.logout') }}" data-confirm-yes="{{ __('confirm.logout_yes') }}">{{ __('panel.logout') }}</button></form>
            </div>
        @endif
    </div>
</header>
