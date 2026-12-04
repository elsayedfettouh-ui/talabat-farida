<div class="auth">
    <h1 tabindex="-1">{{ __('store.track.title') }}</h1>
    <p class="muted">{{ __('store.track.intro') }}</p>
    <form id="coform" wire:submit="track" novalidate>
        <div>
            <label for="t-no">{{ __('store.track.no') }}</label>
            <input class="input num" id="t-no" wire:model="no" inputmode="numeric" dir="ltr" style="text-align:right" maxlength="12" aria-describedby="e-no" @error('no') aria-invalid="true" @enderror>
            <span class="error" id="e-no">@error('no'){{ $message }}@enderror</span>
        </div>
        <div>
            <label for="t-phone">{{ __('store.login.phone') }}</label>
            <input class="input" id="t-phone" wire:model="phone" type="tel" inputmode="tel" autocomplete="tel" dir="ltr" style="text-align:right" maxlength="20" aria-describedby="e-tphone" @error('phone') aria-invalid="true" @enderror>
            <span class="error" id="e-tphone">@error('phone'){{ $message }}@enderror</span>
        </div>
        <p class="error" role="alert">@error('track'){{ $message }}@enderror</p>
        @if (app()->isLocal())
            <p class="note">{{ __('store.track.preview_hint_1') }} <bdi class="num">1000</bdi> {{ __('store.track.preview_hint_2') }} <bdi class="num">{{ \App\Orders\OrderStore::DEMO_PHONE }}</bdi>.</p>
        @endif
        <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('store.track.submit') }}</button>
    </form>
    @unless (app(\App\Account\Customer::class)->check())
        <p class="small muted" style="margin-top:20px">{{ __('store.track.have_account') }} <a class="link" href="{{ route('login') }}">{{ __('store.track.sign_in') }}</a> {{ __('store.track.see_all') }}</p>
    @endunless
</div>
