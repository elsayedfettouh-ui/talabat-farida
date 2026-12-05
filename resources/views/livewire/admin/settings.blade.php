<div>
    <h1 tabindex="-1">{{ __('admin.settings.title') }}</h1>
    <form wire:submit="save" novalidate>
        <section class="pbox">
            <h2>{{ __('admin.settings.store') }}</h2>
            <div class="pgrid">
                <div>
                    <label for="s-currency">{{ __('admin.settings.currency') }}</label>
                    <select class="input" id="s-currency" wire:model="currency" aria-describedby="h-currency e-currency" @error('currency') aria-invalid="true" @enderror>
                        @foreach ($currencies as $code => [$name, $symbol])
                            <option value="{{ $code }}">{{ $name }} ({{ $symbol }})</option>
                        @endforeach
                    </select>
                    <small class="muted" id="h-currency">{{ __('admin.settings.currency_hint') }}</small>
                    <span class="error" id="e-currency">@error('currency'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="s-tax">{{ __('admin.settings.tax_rate') }}</label>
                    <input class="input num" id="s-tax" type="text" inputmode="decimal" dir="ltr" wire:model="tax_rate" aria-describedby="h-tax e-tax" @error('tax_rate') aria-invalid="true" @enderror>
                    <small class="muted" id="h-tax">{{ __('admin.settings.tax_rate_hint') }}</small>
                    <span class="error" id="e-tax">@error('tax_rate'){{ $message }}@enderror</span>
                </div>
            </div>
        </section>

        <section class="pbox">
            <h2>{{ __('admin.settings.commission') }}</h2>
            <p class="muted small">{{ __('admin.settings.commission_hint') }}</p>
            <div class="pgrid">
                <div>
                    <label for="s-ctype">{{ __('admin.commission_type') }}</label>
                    <select class="input" id="s-ctype" wire:model.live="commission_type">
                        <option value="">{{ __('admin.settings.commission_none') }}</option>
                        @foreach (__('admin.commission_types') as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="error">@error('commission_type'){{ $message }}@enderror</span>
                </div>
                @if ($commission_type !== '')
                    <div>
                        <label for="s-cvalue">{{ __('admin.commission_value') }}</label>
                        <input class="input num" id="s-cvalue" type="text" inputmode="decimal" dir="ltr" wire:model="commission_value" @error('commission_value') aria-invalid="true" @enderror>
                        <span class="error">@error('commission_value'){{ $message }}@enderror</span>
                    </div>
                @endif
            </div>
        </section>

        <section class="pbox">
            <h2>{{ __('admin.settings.owner') }}</h2>
            <div class="pgrid">
                <div>
                    <label for="s-ship">{{ __('admin.settings.owner_shipping') }}</label>
                    <input class="input num" id="s-ship" type="text" inputmode="decimal" dir="ltr" wire:model="shipping_fee" @error('shipping_fee') aria-invalid="true" @enderror>
                    <span class="error">@error('shipping_fee'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="s-vat">{{ __('admin.settings.owner_vat') }}</label>
                    <input class="input num" id="s-vat" type="text" inputmode="numeric" dir="ltr" maxlength="15" wire:model="vat_number" aria-describedby="h-vat" @error('vat_number') aria-invalid="true" @enderror>
                    <small class="muted" id="h-vat">{{ __('admin.settings.owner_vat_hint') }}</small>
                    <span class="error">@error('vat_number'){{ $message }}@enderror</span>
                </div>
                <label class="check full"><input type="checkbox" wire:model="tax_enabled"> {{ __('admin.settings.owner_tax') }}</label>
            </div>
        </section>

        <div class="pactions">
            <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('admin.save') }}</button>
        </div>
    </form>
</div>
