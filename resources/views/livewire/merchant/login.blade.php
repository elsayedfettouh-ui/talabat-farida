<div class="auth">
    <h1 tabindex="-1">{{ __('panel.merchant.login_title') }}</h1>
    <div class="ptabs" role="tablist">
        <button type="button" role="tab" aria-selected="{{ $tab === 'email' ? 'true' : 'false' }}" wire:click="show('email')">{{ __('panel.merchant.tab_email') }}</button>
        <button type="button" role="tab" aria-selected="{{ $tab === 'phone' ? 'true' : 'false' }}" wire:click="show('phone')">{{ __('panel.merchant.tab_phone') }}</button>
    </div>

    @if ($tab === 'email')
        <form wire:submit="loginWithPassword" novalidate>
            <div>
                <label for="m-email">{{ __('panel.email') }}</label>
                <input class="input" id="m-email" type="email" wire:model="email" autocomplete="username" dir="ltr" style="text-align:right" aria-describedby="e-email" @error('email') aria-invalid="true" @enderror>
                <span class="error" id="e-email">@error('email'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="m-password">{{ __('panel.password') }}</label>
                <input class="input" id="m-password" type="password" wire:model="password" autocomplete="current-password">
            </div>
            <label class="check"><input type="checkbox" wire:model="remember"> {{ __('panel.remember') }}</label>
            <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('panel.login') }}</button>
            <p class="links"><button type="button" wire:click="show('phone')">{{ __('panel.merchant.forgot') }}</button></p>
        </form>
    @elseif ($sentTo === '')
        <form wire:submit="send" novalidate>
            <div>
                <label for="m-phone">{{ __('store.login.phone') }}</label>
                <input class="input" id="m-phone" type="tel" inputmode="tel" wire:model="phone" autocomplete="tel" dir="ltr" style="text-align:right" aria-describedby="e-phone" @error('phone') aria-invalid="true" @enderror>
                <span class="error" id="e-phone">@error('phone'){{ $message }}@enderror</span>
            </div>
            <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('store.login.send') }}</button>
        </form>
    @else
        <form wire:submit="verify" novalidate>
            <p class="muted">{{ __('store.login.sent_to') }} <bdi class="num">{{ $sentTo }}</bdi></p>
            <div>
                <label for="m-code">{{ __('store.login.code') }}</label>
                <input class="input otp num" id="m-code" wire:model="code" inputmode="numeric" autocomplete="one-time-code" maxlength="4" dir="ltr" aria-describedby="e-code" @error('code') aria-invalid="true" @enderror>
                <span class="error" id="e-code">@error('code'){{ $message }}@enderror</span>
            </div>
            @if (app()->isLocal() && config('services.sms.driver') !== 'taqnyat')
                <p class="note">{{ __('store.login.preview_hint') }}</p>
            @endif
            <label class="check"><input type="checkbox" wire:model="remember"> {{ __('panel.remember') }}</label>
            <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('store.login.verify') }}</button>
            <div class="alt"><button type="button" wire:click="changeNumber">{{ __('store.login.change') }}</button><button type="button" wire:click="send">{{ __('store.login.resend') }}</button></div>
        </form>
    @endif

    <p class="links" style="margin-block-start:var(--s4)">
        <span>{{ __('panel.merchant.no_account') }} <a href="{{ route('merchant.register') }}">{{ __('panel.merchant.register_link') }}</a></span>
    </p>
</div>
