<div class="auth">
    <h1 tabindex="-1">{{ __('panel.admin.challenge_title') }}</h1>
    <p class="muted">{{ __('panel.admin.challenge_intro') }}</p>
    <form wire:submit="verify" novalidate>
        <div>
            <label for="a-code">{{ __('panel.admin.challenge_code') }}</label>
            <input class="input num" id="a-code" wire:model="code" autocomplete="one-time-code" maxlength="9" dir="ltr" style="text-align:center" aria-describedby="e-code" @error('code') aria-invalid="true" @enderror>
            <span class="error" id="e-code">@error('code'){{ $message }}@enderror</span>
        </div>
        <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('panel.admin.confirm') }}</button>
    </form>
</div>
