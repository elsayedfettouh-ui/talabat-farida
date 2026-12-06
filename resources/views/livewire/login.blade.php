<div class="auth">
    @if ($sentTo === '')
        <h1 tabindex="-1">{{ __('store.login.title') }}</h1>
        <p class="muted">{{ __('store.login.intro') }}</p>
        <form id="coform" wire:submit="send" novalidate>
            <div>
                <label for="l-phone">{{ __('store.login.phone') }}</label>
                <input class="input" id="l-phone" wire:model="phone" type="tel" inputmode="tel" autocomplete="tel" dir="ltr" style="text-align:right" maxlength="20" aria-describedby="e-phone" @error('phone') aria-invalid="true" @enderror>
                <span class="error" id="e-phone">@error('phone'){{ $message }}@enderror</span>
            </div>
            <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('store.login.send') }}</button>
        </form>
    @else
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
            <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('store.login.verify') }}</button>
            <div class="alt" wire:key="alt-{{ $sentAt }}" x-data="{ left: {{ $wait }} }" x-init="const t = setInterval(() => { if (left > 0) left--; else clearInterval(t) }, 1000)">
                <button type="button" wire:click="changeNumber">{{ __('store.login.change') }}</button>
                <button type="button" wire:click="resend" x-bind:disabled="left > 0" @disabled($wait > 0)
                    x-text="left > 0 ? @js(__('store.login.resend_in')).replace(':s', left) : @js(__('store.login.resend'))">{{ $wait > 0 ? __('store.login.resend_in', ['s' => $wait]) : __('store.login.resend') }}</button>
            </div>
        </form>
    @endif
</div>
