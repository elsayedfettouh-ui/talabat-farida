{{-- One sign-in page: Google for buyers, email and password for merchants and the admin (docs/14-egypt.md, part 2). --}}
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
            <form wire:submit="loginWithPassword" novalidate>
                <div>
                    <label for="l-email">{{ __('panel.email') }}</label>
                    <input class="input" id="l-email" type="email" wire:model="email" autocomplete="username" dir="ltr" style="text-align:right" aria-describedby="e-email" @error('email') aria-invalid="true" @enderror>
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
        @else
            <p class="muted">{{ __('store.login.intro') }}</p>
            @if (session('google_error'))
                <p class="error" role="alert">{{ session('google_error') }}</p>
            @endif
            @if ($google)
                {{-- A plain link out to Google; the box asks to stay signed in (D-090). --}}
                <form method="get" action="{{ route('auth.google') }}">
                    <label class="check"><input type="checkbox" name="remember" value="1" checked> {{ __('panel.remember') }}</label>
                    <button class="btn google" type="submit">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 48 48"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>
                        {{ __('store.login.google') }}
                    </button>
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
