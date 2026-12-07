{{-- One sign-in for everyone (docs/12-accounts.md, parts 9 and 9.1, D-193, D-202). --}}
<div class="auth">
    <img class="brand" src="{{ asset('brand/logo.png') }}" alt="{{ __('store.name') }}" width="160" height="112">
    @if ($choosing !== '' && $choosingBy === 'email')
        <h1 tabindex="-1">{{ __('store.login.choose_title') }}</h1>
        <div class="choose">
            <button class="btn" type="button" wire:click="choose('admin')" wire:loading.attr="disabled">{{ __('store.login.as_admin') }}</button>
            <button class="btn line" type="button" wire:click="choose('merchant')" wire:loading.attr="disabled">{{ __('store.login.as_merchant', ['store' => $choosing]) }}</button>
        </div>
    @elseif ($choosing !== '')
        <h1 tabindex="-1">{{ __('store.login.choose_title') }}</h1>
        <p class="muted">{{ __('store.login.choose_intro') }}</p>
        <div class="choose">
            <button class="btn" type="button" wire:click="choose('merchant')" wire:loading.attr="disabled">{{ __('store.login.as_merchant', ['store' => $choosing]) }}</button>
            <button class="btn line" type="button" wire:click="choose('buyer')" wire:loading.attr="disabled">{{ __('store.login.as_buyer') }}</button>
        </div>
    @elseif ($sentTo !== '')
        <h1 tabindex="-1">{{ __('store.login.code_title') }}</h1>
        <p class="muted">{{ __('store.login.sent_to') }} <bdi class="num">{{ $sentTo }}</bdi></p>
        <form id="coform" wire:submit="verify" novalidate>
            <div>
                <label for="l-code">{{ __('store.login.code') }}</label>
                <input class="input otp num" id="l-code" wire:model="code" inputmode="numeric" autocomplete="one-time-code" maxlength="4" dir="ltr" aria-describedby="e-code" @error('code') aria-invalid="true" @enderror>
                <span class="error" id="e-code">@error('code'){{ $message }}@enderror</span>
            </div>
            @if (app()->isLocal() && config('services.sms.driver') !== 'taqnyat')
                <p class="note">{{ __('store.login.preview_hint') }}</p>
            @endif
            <label class="check"><input type="checkbox" wire:model="remember"> {{ __('panel.remember') }}</label>
            <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('store.login.verify') }}</button>
            <div class="alt" wire:key="alt-{{ $sentAt }}" x-data="{ left: {{ $wait }} }" x-init="const t = setInterval(() => { if (left > 0) left--; else clearInterval(t) }, 1000)">
                <button type="button" wire:click="changeNumber">{{ __('store.login.change') }}</button>
                <button type="button" wire:click="resend" x-bind:disabled="left > 0" @disabled($wait > 0)
                    x-text="left > 0 ? @js(__('store.login.resend_in')).replace(':s', left) : @js(__('store.login.resend'))">{{ $wait > 0 ? __('store.login.resend_in', ['s' => $wait]) : __('store.login.resend') }}</button>
            </div>
        </form>
    @else
        <h1 tabindex="-1">{{ __('store.login.title') }}</h1>
        <div class="ptabs" role="tablist">
            <button type="button" role="tab" aria-selected="{{ $tab === 'phone' ? 'true' : 'false' }}" wire:click="show('phone')">{{ __('store.login.tab_phone') }}</button>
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
                <p class="links"><button type="button" wire:click="show('phone')">{{ __('panel.merchant.forgot') }}</button></p>
            </form>
        @else
            <p class="muted">{{ __('store.login.intro') }}</p>
            <form id="coform" wire:submit="send" novalidate>
                <div>
                    <label for="l-phone">{{ __('store.login.phone') }}</label>
                    <input class="input" id="l-phone" wire:model="phone" type="tel" inputmode="tel" autocomplete="tel" dir="ltr" style="text-align:right" maxlength="20" aria-describedby="e-phone" @error('phone') aria-invalid="true" @enderror>
                    <span class="error" id="e-phone">@error('phone'){{ $message }}@enderror</span>
                </div>
                <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('store.login.send') }}</button>
            </form>
        @endif

        <p class="links" style="margin-block-start:var(--s4)">
            <span>{{ __('store.login.merchant_new') }} <a href="{{ route('merchant.register') }}">{{ __('panel.merchant.register_link') }}</a></span>
        </p>
    @endif
</div>
