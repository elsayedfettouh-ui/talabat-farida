{{--
    The row being edited in the two shipping screens (docs/14-egypt.md, part 5.1): one cell across the
    table, kept inside the visible part, so the save button shows on a phone without scrolling the table.
    $name: the governorate; $columns: the table's columns; $open: the checkbox label.
--}}
<td colspan="{{ $columns }}">
    <div style="position:sticky;inset-inline-start:0;width:min(100%, calc(100vw - 72px));max-width:640px;white-space:normal">
        <p><strong>{{ $name }}</strong></p>
        <div class="pgrid">
            <div>
                <label for="g-fee">{{ __('admin.shipping.fee') }}</label>
                <input class="input num" id="g-fee" type="text" inputmode="decimal" dir="ltr" wire:model="shipping_fee" aria-describedby="e-g-fee" @error('shipping_fee') aria-invalid="true" @enderror>
                <span class="error" id="e-g-fee">@error('shipping_fee'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="g-extra">{{ __('admin.shipping.extra') }}</label>
                <input class="input num" id="g-extra" type="text" inputmode="decimal" dir="ltr" wire:model="extra_kg_fee" aria-describedby="e-g-extra" @error('extra_kg_fee') aria-invalid="true" @enderror>
                <span class="error" id="e-g-extra">@error('extra_kg_fee'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="g-days">{{ __('admin.shipping.days') }}</label>
                <input class="input" id="g-days" type="text" maxlength="50" wire:model="delivery_days" placeholder="{{ __('admin.shipping.days_example') }}" aria-describedby="e-g-days" @error('delivery_days') aria-invalid="true" @enderror>
                <span class="error" id="e-g-days">@error('delivery_days'){{ $message }}@enderror</span>
            </div>
            <div>
                <label class="check"><input type="checkbox" wire:model="is_active"> {{ $open }}</label>
            </div>
        </div>
        <div class="pactions">
            <button class="btn" type="button" data-confirm="{{ __('confirm.save') }}" wire:click="save" wire:loading.attr="disabled">{{ __('admin.save') }}</button>
            <button class="btn line" type="button" wire:click="cancel">{{ __('admin.cancel') }}</button>
        </div>
    </div>
</td>
