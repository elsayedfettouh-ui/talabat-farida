<div>
    <x-panel-back :href="route('merchant.store')" :to="__('merchant.store.title')" />
    <h1 tabindex="-1">{{ __('merchant.changes.title') }}</h1>
    <p class="note">{{ __('merchant.changes.note') }}</p>

    @error('state') <p class="error" role="alert">{{ $message }}</p> @enderror

    <form wire:submit="submit" novalidate data-edit>
        <section class="pbox pgrid">
            <div>
                <label for="c-trade">{{ __('admin.merchants.trade_name') }}</label>
                <input class="input" id="c-trade" type="text" maxlength="150" wire:model="trade_name" @error('trade_name') aria-invalid="true" @enderror aria-describedby="e-trade">
                <span class="error" id="e-trade">@error('trade_name'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="c-cr">{{ __('admin.merchants.cr_number') }}</label>
                <input class="input num" id="c-cr" type="text" inputmode="numeric" dir="ltr" wire:model="cr_number" @error('cr_number') aria-invalid="true" @enderror aria-describedby="e-cr">
                <span class="error" id="e-cr">@error('cr_number'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="c-iban">{{ __('admin.merchants.iban') }}</label>
                <input class="input num" id="c-iban" type="text" dir="ltr" wire:model="iban" @error('iban') aria-invalid="true" @enderror aria-describedby="e-iban">
                <span class="error" id="e-iban">@error('iban'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="c-vat">{{ __('admin.merchants.vat_number') }}</label>
                <input class="input num" id="c-vat" type="text" inputmode="numeric" dir="ltr" wire:model="vat_number" @error('vat_number') aria-invalid="true" @enderror aria-describedby="e-vat">
                <span class="error" id="e-vat">@error('vat_number'){{ $message }}@enderror</span>
            </div>
            <div class="full">
                <label class="check"><input type="checkbox" wire:model.live="tax_enabled"> {{ __('panel.merchant.tax_enabled') }}</label>
            </div>
        </section>

        <section class="pbox">
            <h2>{{ __('admin.merchants.files') }}</h2>
            <p class="muted small">{{ __('merchant.changes.files_hint') }}</p>
            @foreach (\App\Enums\DocumentType::cases() as $type)
                @php($key = 'files.'.$type->value)
                <div class="pfile">
                    <label for="f-{{ $type->value }}">{{ __('admin.documents.'.$type->value) }}</label>
                    <input class="input" id="f-{{ $type->value }}" type="file" accept="application/pdf,.pdf" wire:model="{{ $key }}" aria-describedby="e-{{ $type->value }}" @error($key) aria-invalid="true" @enderror>
                    @if ($waiting->has($type->value))
                        <small>{{ __('merchant.changes.file_waiting') }} <bdi>{{ $waiting[$type->value]['original_name'] }}</bdi></small>
                    @elseif ($current->has($type->value))
                        <small>{{ __('panel.merchant.file_current') }} <bdi>{{ $current[$type->value]->original_name }}</bdi></small>
                    @endif
                    <span class="error" id="e-{{ $type->value }}">@error($key){{ $message }}@enderror</span>
                </div>
            @endforeach
        </section>

        <div class="pactions">
            <button class="btn" type="submit" data-confirm="{{ __('confirm.changes_send') }}" wire:loading.attr="disabled">{{ __('merchant.changes.send') }}</button>
            <x-form-discard />
        </div>
    </form>
</div>
