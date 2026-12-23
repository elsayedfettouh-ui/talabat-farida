{{-- Commission fields: a percent of the price or an amount per piece (D-060, D-099). --}}
@may('money')
<fieldset class="pcommission">
    <legend>{{ __('admin.commission') }}</legend>
    <div class="pgrid">
        <div>
            <label for="c-type">{{ __('admin.commission_type') }}</label>
            <select class="input" id="c-type" wire:model.live="commission_type" @error('commission_type') aria-invalid="true" @enderror aria-describedby="e-c-type">
                <option value="">{{ __('admin.product.choose') }}</option>
                @foreach (__('admin.commission_types') as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <span class="error" id="e-c-type">@error('commission_type'){{ $message }}@enderror</span>
        </div>
        <div>
            <label for="c-value">{{ __('admin.commission_value') }}</label>
            <input class="input num" id="c-value" type="text" inputmode="decimal" dir="ltr" wire:model="commission_value" @error('commission_value') aria-invalid="true" @enderror aria-describedby="e-c-value">
            <span class="error" id="e-c-value">@error('commission_value'){{ $message }}@enderror</span>
        </div>
    </div>
</fieldset>
@else
    {{-- Shown only: an account without "money" cannot pick it (docs/08-admin.md, part 6.1, D-509). --}}
    <p>
        <strong>{{ __('admin.commission') }}:</strong>
        <span class="num">{{ $commission_type === '' ? '—' : \App\Admin\Commission::fromInput($commission_type, $commission_value)->label() }}</span>
        <small class="muted">{{ __('admin.staff.commission_note') }}</small>
    </p>
    <span class="error" id="e-c-type">@error('commission_type'){{ $message }}@enderror</span>
@endmay
