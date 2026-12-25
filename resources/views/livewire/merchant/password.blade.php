<div class="auth">
    @unless ($forced)
        <x-panel-back :href="route('merchant.account')" :to="__('merchant.account.title')" />
    @endunless
    <h1 tabindex="-1">{{ __('panel.merchant.password_title') }}</h1>
    @if ($forced)
        <p class="note">{{ __('panel.merchant.password_forced') }}</p>
    @endif
    <form wire:submit="save" novalidate>
        <div>
            <label for="p-password">{{ __('panel.merchant.password_new') }}</label>
            <input class="input" id="p-password" type="password" wire:model="password" autocomplete="new-password" aria-describedby="e-password h-password" @error('password') aria-invalid="true" @enderror>
            <small class="muted" id="h-password">{{ __('panel.password_hint') }}</small>
            <span class="error" id="e-password">@error('password'){{ $message }}@enderror</span>
        </div>
        <div>
            <label for="p-password2">{{ __('panel.password_confirm') }}</label>
            <input class="input" id="p-password2" type="password" wire:model="password_confirmation" autocomplete="new-password">
        </div>
        <button class="btn" type="submit" data-confirm="{{ __('confirm.password') }}" wire:loading.attr="disabled">{{ __('panel.merchant.password_title') }}</button>
    </form>
</div>
