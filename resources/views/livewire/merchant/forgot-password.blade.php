<div class="auth">
    <h1 tabindex="-1">{{ __('panel.merchant.reset.forgot_title') }}</h1>
    @if ($sent)
        <p class="note" role="status">{{ __('panel.merchant.reset.sent') }}</p>
        @if (app()->isLocal() && config('mail.default') === 'log')
            <p class="note">{{ __('merchant.code.preview_hint') }}</p>
        @endif
    @else
        <p class="muted">{{ __('panel.merchant.reset.forgot_intro') }}</p>
        <form wire:submit="send" novalidate>
            <div>
                <label for="f-email">{{ __('panel.email') }}</label>
                <input class="input" id="f-email" type="email" wire:model="email" autocomplete="username" dir="ltr" style="text-align:right" aria-describedby="e-email" @error('email') aria-invalid="true" @enderror>
                <span class="error" id="e-email">@error('email'){{ $message }}@enderror</span>
            </div>
            <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('panel.merchant.reset.send') }}</button>
        </form>
    @endif
    <p class="links"><a href="{{ route('login') }}">{{ __('panel.merchant.reset.back') }}</a></p>
</div>
