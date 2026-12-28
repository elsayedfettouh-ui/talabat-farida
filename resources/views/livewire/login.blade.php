{{-- One sign-in page: Google for buyers, email and password for merchants and the admin (docs/14-egypt.md, part 2),
     and Google for merchants and staff (docs/15-pre-launch.md, part 43). --}}
<div class="auth">
    <img class="brand" src="{{ asset('brand/logo.png') }}" alt="{{ __('store.name') }}" width="160" height="112">
    @if ($choosing !== '')
        <h1 tabindex="-1">{{ __('store.login.choose_title') }}</h1>
        <div class="choose">
            <button class="btn" type="button" wire:click="choose('admin')" wire:loading.attr="disabled">{{ __('store.login.as_admin') }}</button>
            <button class="btn line" type="button" wire:click="choose('merchant')" wire:loading.attr="disabled">{{ __('store.login.as_merchant', ['store' => $choosing]) }}</button>
        </div>
    @else
        <h1 tabindex="-1">{{ __('store.login.title') }}</h1>
        <div class="ptabs" role="tablist">
            <button type="button" role="tab" aria-selected="{{ $tab === 'buyer' ? 'true' : 'false' }}" wire:click="show('buyer')">{{ __('store.login.tab_buyer') }}</button>
            <button type="button" role="tab" aria-selected="{{ $tab === 'email' ? 'true' : 'false' }}" wire:click="show('email')">{{ __('store.login.tab_email') }}</button>
        </div>

        @if ($tab === 'email')
            <p class="muted">{{ __('store.login.email_intro') }}</p>
            @if (session('google_error'))
                <p class="error" role="alert">{{ session('google_error') }}</p>
            @endif
            <form wire:submit="loginWithPassword" novalidate>
                <div>
                    <label for="l-email">{{ __('panel.email') }}</label>
                    <input class="input" id="l-email" type="email" wire:model="email" autocomplete="username" dir="ltr" style="text-align:{{ \App\Support\Language::start() }}" aria-describedby="e-email" @error('email') aria-invalid="true" @enderror>
                    <span class="error" id="e-email">@error('email'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="l-password">{{ __('panel.password') }}</label>
                    <input class="input" id="l-password" type="password" wire:model="password" autocomplete="current-password">
                </div>
                <label class="check"><input type="checkbox" wire:model="remember"> {{ __('panel.remember') }}</label>
                <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('panel.login') }}</button>
                <p class="links"><a href="{{ route('merchant.password.request') }}">{{ __('panel.merchant.forgot') }}</a></p>
            </form>
            @if ($google)
                <form method="get" action="{{ route('auth.google') }}">
                    <input type="hidden" name="as" value="merchant">
                    {{-- Follows the "remember me" box above, so the page shows one box. --}}
                    <input type="hidden" name="remember" value="1" x-data x-bind:value="$wire.remember ? 1 : 0">
                    <x-google-button>{{ __('store.login.google_merchant') }}</x-google-button>
                    <small class="muted">{{ __('store.login.google_merchant_hint') }}</small>
                </form>
            @endif
        @else
            <p class="muted">{{ __('store.login.intro') }}</p>
            @if (session('google_error'))
                <p class="error" role="alert">{{ session('google_error') }}</p>
            @endif
            @if ($google)
                {{-- A plain link out to Google; the box asks to stay signed in (D-090). --}}
                <form method="get" action="{{ route('auth.google') }}">
                    <label class="check"><input type="checkbox" name="remember" value="1" checked> {{ __('panel.remember') }}</label>
                    <x-google-button>{{ __('store.login.google') }}</x-google-button>
                </form>
            @else
                <p class="note">{{ __('store.login.google_off') }}</p>
            @endif
            <p class="small muted">{{ __('store.login.guest_hint') }}</p>
        @endif

        <p class="links" style="margin-block-start:var(--s4)">
            <span>{{ __('store.login.merchant_new') }} <a href="{{ route('merchant.register') }}">{{ __('panel.merchant.register_link') }}</a></span>
        </p>
    @endif
</div>
