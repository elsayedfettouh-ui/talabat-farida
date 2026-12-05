<div class="auth">
    @if ($recovery)
        <h1 tabindex="-1">{{ __('panel.admin.codes_title') }}</h1>
        <p class="note">{{ __('panel.admin.codes_intro') }}</p>
        <ul class="pcodes" style="margin-block:var(--s4)">
            @foreach ($recovery as $code)
                <li>{{ $code }}</li>
            @endforeach
        </ul>
        <button class="btn" type="button" wire:click="finish">{{ __('panel.admin.codes_done') }}</button>
    @else
        <h1 tabindex="-1">{{ __('panel.admin.setup_title') }}</h1>
        <p class="muted">{{ __('panel.admin.setup_intro') }}</p>
        @if ($qr)
            <div class="pqr" style="margin-block:var(--s4)">
                {!! $qr !!}
                <small class="muted">{{ __('panel.admin.setup_key') }}</small>
                <span class="pkey">{{ $secret }}</span>
            </div>
        @endif
        <form wire:submit="confirm" novalidate>
            <div>
                <label for="a-code">{{ __('panel.admin.code') }}</label>
                <input class="input otp num" id="a-code" wire:model="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" dir="ltr" aria-describedby="e-code" @error('code') aria-invalid="true" @enderror>
                <span class="error" id="e-code">@error('code'){{ $message }}@enderror</span>
            </div>
            <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('panel.admin.confirm') }}</button>
        </form>
    @endif
</div>
