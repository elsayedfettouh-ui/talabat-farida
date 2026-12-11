<div class="auth">
    <h1 tabindex="-1">{{ __('panel.merchant.reset.title') }}</h1>
    <form wire:submit="save" novalidate>
        <div>
            <label for="r-email">{{ __('panel.email') }}</label>
            <input class="input" id="r-email" type="email" wire:model="email" autocomplete="username" dir="ltr" style="text-align:right" aria-describedby="e-email" @error('email') aria-invalid="true" @enderror>
            <span class="error" id="e-email">@error('email'){{ $message }}@enderror</span>
        </div>
        <div>
            <label for="r-password">{{ __('panel.merchant.password_new') }}</label>
            <input class="input" id="r-password" type="password" wire:model="password" autocomplete="new-password" aria-describedby="e-password h-password" @error('password') aria-invalid="true" @enderror>
            <small class="muted" id="h-password">{{ __('panel.password_hint') }}</small>
            <span class="error" id="e-password">@error('password'){{ $message }}@enderror</span>
        </div>
        <div>
            <label for="r-password2">{{ __('panel.password_confirm') }}</label>
            <input class="input" id="r-password2" type="password" wire:model="password_confirmation" autocomplete="new-password">
        </div>
        <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('panel.merchant.reset.save') }}</button>
    </form>
    <p class="links"><a href="{{ route('merchant.password.request') }}">{{ __('panel.merchant.reset.again') }}</a></p>
</div>
