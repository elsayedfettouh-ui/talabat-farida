{{--
    Stock in or out (docs/16-reports.md, parts 5.4 and 5.5): written at once by the super admin, sent as a
    request by the merchant. $action: the Livewire method; $title; $button; $note: shown under the title, or null.
--}}
<form class="pbox noprint" wire:submit="{{ $action }}" novalidate>
    <h2>{{ $title }}</h2>
    @if ($note)<p class="small muted">{{ $note }}</p>@endif
    <fieldset class="opts">
        <legend>{{ __('stock.add.type') }}</legend>
        @foreach ([\App\Models\StockMovement::IN, \App\Models\StockMovement::OUT] as $t)
            <label class="opt"><input type="radio" name="type" value="{{ $t }}" wire:model="type"> <span>{{ __('stock.types.'.$t) }}</span></label>
        @endforeach
    </fieldset>
    <div class="pgrid">
        <div>
            <label for="s-qty">{{ __('stock.add.qty') }}</label>
            <input class="input" id="s-qty" type="text" inputmode="numeric" dir="ltr" wire:model="qty" aria-describedby="e-qty" @error('qty') aria-invalid="true" @enderror>
            <span class="error" id="e-qty">@error('qty'){{ $message }}@enderror</span>
        </div>
        <div>
            <label for="s-reason">{{ __('stock.add.reason') }}</label>
            <input class="input" id="s-reason" type="text" maxlength="255" wire:model="reason" aria-describedby="h-reason e-reason" @error('reason') aria-invalid="true" @enderror>
            <small class="muted" id="h-reason">{{ __('stock.add.reason_hint') }}</small>
            <span class="error" id="e-reason">@error('reason'){{ $message }}@enderror</span>
        </div>
    </div>
    <div class="pactions">
        <button class="btn" type="submit" data-confirm="{{ __('confirm.stock_'.$action) }}" wire:loading.attr="disabled" wire:target="{{ $action }}">{{ $button }}</button>
    </div>
</form>
