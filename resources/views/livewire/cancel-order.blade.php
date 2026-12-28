<div>
    @if ($order?->cancellableByBuyer())
        <div class="co-cancel" x-data="{ ask: false }">
            <button class="btn line" type="button" x-show="! ask" x-on:click="ask = true">{{ __('store.orders.cancel') }}</button>
            <div class="note" x-show="ask" x-cloak role="alertdialog" aria-labelledby="cancel-q">
                <p id="cancel-q">{{ __('store.orders.cancel_confirm') }}</p>
                <div class="co-acts">
                    <button class="btn hot" type="button" wire:click="cancel" wire:loading.attr="disabled">{{ __('store.orders.cancel_yes') }}</button>
                    <button class="btn line" type="button" x-on:click="ask = false">{{ __('store.orders.cancel_no') }}</button>
                </div>
            </div>
            @error('cancel')<p class="error" role="alert">{{ $message }}</p>@enderror
        </div>
    @endif
</div>
