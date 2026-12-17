{{-- Reason box for reject and suspend (AsksReason). --}}
<form class="pbox preasonbox" wire:submit="{{ $asking }}" novalidate>
    <h2>{{ $title }}</h2>
    <label for="reason" class="sr">{{ __('admin.reason') }}</label>
    <textarea class="input" id="reason" rows="3" wire:model="reason" maxlength="500" aria-describedby="reason-hint e-reason" @error('reason') aria-invalid="true" @enderror autofocus></textarea>
    <small class="muted" id="reason-hint">{{ __('admin.reason_hint') }}</small>
    <span class="error" id="e-reason">@error('reason'){{ $message }}@enderror</span>
    <div class="pactions">
        <button class="btn" type="submit" data-confirm-danger data-confirm-yes="{{ $button }}" data-confirm="{{ __('confirm.with_reason', ['action' => $button]) }}" wire:loading.attr="disabled">{{ $button }}</button>
        <button class="btn line" type="button" wire:click="cancel">{{ __('admin.cancel') }}</button>
    </div>
</form>
