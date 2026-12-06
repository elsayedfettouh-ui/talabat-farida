{{-- Remove a buyer's personal data on request (D-160, docs/09-security.md, part 7). --}}
<div>
    @if ($asking)
        <section class="pbox" role="alertdialog" aria-labelledby="erase-title" aria-describedby="erase-warning">
            <h2 id="erase-title">{{ __('admin.customers.erase.title') }}</h2>
            <p id="erase-warning">{{ __('admin.customers.erase.warning') }}</p>
            @error('erase')<p class="error" role="alert">{{ $message }}</p>@enderror
            <div class="pactions">
                <button class="btn" type="button" wire:click="erase" wire:loading.attr="disabled">{{ __('admin.customers.erase.confirm') }}</button>
                <button class="btn line" type="button" wire:click="close">{{ __('admin.cancel') }}</button>
            </div>
        </section>
    @else
        <div class="pactions">
            <button class="btn line" type="button" wire:click="ask">{{ __('admin.customers.erase.button') }}</button>
        </div>
    @endif
</div>
