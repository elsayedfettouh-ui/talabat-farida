@inject('catalog', 'App\Catalog\Catalog')
@php($other = \App\Support\Language::other())
@php($otherName = \App\Support\Language::NAMES[$other])
@php($current = request()->is('c/*') ? request()->segment(2) : (request()->is('products') ? 'all' : null))
<header>
    <div class="wrap bar">
        <div style="display:flex;align-items:center;gap:4px">
            <button class="menu-btn" id="menu" type="button" aria-expanded="false" aria-controls="cats" aria-label="{{ __('store.header.menu') }}">
                <svg class="ic" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <x-logo />
        </div>
        <div class="sbar">
            {{-- Phones only: the shortcut home, on the search row so it never crowds the icons (D-523). The menu has it too (D-538), and wider screens have it first in the links below. --}}
            <a class="home-btn" href="{{ url('/') }}" aria-label="{{ __('store.crumb.home') }}" @if (request()->is('/')) aria-current="page" @endif>
                <svg class="ic" aria-hidden="true"><path d="M3.5 11.5 12 4l8.5 7.5"/><path d="M6 9.5V20h12V9.5"/><path d="M10 20v-5.5h4V20"/></svg>
            </a>
            <form class="searchbox" role="search" action="{{ url('/search') }}" method="get">
                <input name="q" type="search" value="{{ request()->is('search') ? request('q') : '' }}" placeholder="{{ __('store.header.search_placeholder') }}" aria-label="{{ __('store.header.search_label') }}" maxlength="100">
                <button type="submit" aria-label="{{ __('store.header.search') }}">
                    <svg class="ic" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
                </button>
            </form>
        </div>
        <div class="acts" style="justify-self:end">
            {{-- This page in the other language (docs/15-pre-launch.md, part 54, D-539): its name on wide screens, "EN" or "ع" on phones. --}}
            <a class="act act-lang" href="{{ \App\Support\Language::current($other, query: true) }}" lang="{{ $other }}" hreflang="{{ $other }}" aria-label="{{ $otherName }}">
                <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.6 2.4 3.9 5.2 3.9 8.5s-1.3 6.1-3.9 8.5c-2.6-2.4-3.9-5.2-3.9-8.5s1.3-6.1 3.9-8.5z"/></svg>
                <span class="lbl">{{ $otherName }}</span>
                <span class="lang-code" aria-hidden="true">{{ $other === 'en' ? 'EN' : 'ع' }}</span>
            </a>
            <a class="act" href="{{ url('/account') }}" aria-label="{{ __('store.header.account') }}">
                <svg class="ic" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20.5c1.2-4 4.3-6 8-6s6.8 2 8 6"/></svg>
                <span class="lbl">{{ __('store.header.account') }}</span>
            </a>
            @if (auth('customer')->check())
                <livewire:notification-bell area="account" />
            @endif
            <livewire:cart-counter />
        </div>
    </div>
    <nav class="wrap cats" id="cats" aria-label="{{ __('store.header.categories') }}">
        <a class="cats-home" href="{{ url('/') }}" @if (request()->is('/')) aria-current="page" @endif><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 11.5 12 4l8.5 7.5"/><path d="M6 9.5V20h12V9.5"/><path d="M10 20v-5.5h4V20"/></svg>{{ __('store.crumb.home') }}</a>
        <a href="{{ url('/products') }}" @if ($current === 'all') aria-current="page" @endif>{{ __('store.header.all') }}</a>
        @foreach ($catalog->categories() as $category)
            <a href="{{ url('/c/'.$category->slug) }}" @if ($current === $category->slug) aria-current="page" @endif>{{ $category->name }}</a>
        @endforeach
        {{-- "Order from the Gulf" (docs/15-pre-launch.md, part 58). --}}
        <a href="{{ route('request') }}" @if (request()->routeIs('request*')) aria-current="page" @endif>{{ __('special.title') }}</a>
        {{-- Phones only: the language in full words (D-539). --}}
        <a class="cats-lang" href="{{ \App\Support\Language::current($other, query: true) }}" lang="{{ $other }}" hreflang="{{ $other }}"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.6 2.4 3.9 5.2 3.9 8.5s-1.3 6.1-3.9 8.5c-2.6-2.4-3.9-5.2-3.9-8.5s1.3-6.1 3.9-8.5z"/></svg>{{ $otherName }}</a>
        {{-- Phones only, last in the menu: sign in, or sign out (D-538). Wider screens have the account in the bar. --}}
        @if (auth('customer')->check())
            <form class="cats-sign" method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" data-confirm="{{ __('confirm.logout') }}" data-confirm-yes="{{ __('confirm.logout_yes') }}"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5v16h5"/><path d="M10 12h10"/><path d="m16.5 8.5 3.5 3.5-3.5 3.5"/></svg>{{ __('store.account.logout') }}</button>
            </form>
        @else
            <a class="cats-sign" href="{{ route('login') }}" @if (request()->is('login')) aria-current="page" @endif><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20.5c1.2-4 4.3-6 8-6s6.8 2 8 6"/></svg>{{ __('store.header.login') }}</a>
        @endif
    </nav>
</header>
