<div class="auth">
    <h1 tabindex="-1">{{ __('panel.admin.login_title') }}</h1>
    <form wire:submit="login" novalidate>
        <div>
            <label for="a-email">{{ __('panel.email') }}</label>
            <input class="input" id="a-email" type="email" wire:model="email" autocomplete="username" dir="ltr" style="text-align:right" aria-describedby="e-email" @error('email') aria-invalid="true" @enderror>
            <span class="error" id="e-email">@error('email'){{ $message }}@enderror</span>
        </div>
        <div>
            <label for="a-password">{{ __('panel.password') }}</label>
            <input class="input" id="a-password" type="password" wire:model="password" autocomplete="current-password">
        </div>
        <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('panel.login') }}</button>
    </form>
</div>
