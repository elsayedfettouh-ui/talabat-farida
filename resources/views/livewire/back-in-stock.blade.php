{{-- "Tell me when it is back", for the variant picked on the page (sel), if any (docs/15-pre-launch.md, part 48, D-533).
     The parts shown and hidden here are Alpine's, so wire:ignore.self keeps a refresh from resetting them. --}}
<div x-data="{
        open: location.hash === '#notify',
        get pick() { return typeof sel !== 'undefined' && sel ? sel.sku : @js($sku) },
        get asked() { return $wire.asked.includes(this.pick) },
    }">
    <p class="note" role="status" x-show="asked" wire:ignore.self style="margin:8px 0;@unless (in_array($sku, $asked, true)) display:none @endunless">{{ __($email ? 'alerts.asked_email' : 'alerts.asked') }}</p>
    <div x-show="! asked" wire:ignore.self @if (in_array($sku, $asked, true)) style="display:none" @endif>
        @if ($email)
            <div class="buyrow"><button class="btn" type="button" x-on:click="$wire.ask(pick)" wire:loading.attr="disabled">{{ __('alerts.button') }}</button></div>
            <p class="small muted" style="margin:6px 0 0">{{ __('alerts.by_email') }} <bdi>{{ $email }}</bdi></p>
        @else
            <div class="buyrow" x-show="! open" wire:ignore.self><button class="btn" type="button" x-on:click="open = true; $nextTick(() => $refs.phone.focus())">{{ __('alerts.button') }}</button></div>
            <form x-show="open" wire:ignore.self style="display:none" x-on:submit.prevent="$wire.ask(pick)" novalidate>
                <label for="bis-phone" style="display:block;font-weight:600;margin-block:8px 4px">{{ __('alerts.phone') }}</label>
                <div style="display:flex;gap:8px">
                    <input class="input" id="bis-phone" x-ref="phone" wire:model="phone" type="tel" inputmode="tel" autocomplete="tel" dir="ltr" style="flex:1;min-width:0;text-align:{{ \App\Support\Language::start() }}" maxlength="20" placeholder="01XXXXXXXXX" aria-describedby="e-bis h-bis" @error('phone') aria-invalid="true" @enderror>
                    <button class="btn" type="submit" style="flex:none" wire:loading.attr="disabled">{{ __('alerts.send') }}</button>
                </div>
                <span class="error" id="e-bis" role="alert">@error('phone'){{ $message }}@enderror</span>
                <p class="small muted" id="h-bis" style="margin:6px 0 0">{{ __('alerts.hint') }}</p>
            </form>
        @endif
    </div>
</div>
