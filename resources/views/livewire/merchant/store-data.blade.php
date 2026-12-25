<div>
    <h1 tabindex="-1">{{ __('merchant.store.title') }}</h1>

    @error('state') <p class="error" role="alert">{{ $message }}</p> @enderror

    {{-- a. Changes at once (part 3.6 a). --}}
    <form class="pbox" wire:submit="save" novalidate data-edit>
        <h2>{{ __('merchant.store.direct') }}</h2>
        <div class="pgrid">
            @foreach ([
                'contact_name' => [__('admin.merchants.contact_name'), 'text', null],
                'city' => [__('admin.merchants.city'), 'text', null],
                'phone' => [__('merchant.store.phone'), 'tel', 'ltr'],
                'email' => [__('merchant.store.email'), 'email', 'ltr'],
            ] as $field => [$label, $type, $dir])
                <div>
                    <label for="s-{{ $field }}">{{ $label }}</label>
                    @if ($field === 'city')
                        <select class="input" id="s-city" wire:model="city" @error('city') aria-invalid="true" @enderror aria-describedby="e-city">
                            <option value="">{{ __('store.checkout.choose_governorate') }}</option>
                            @foreach ($governorates as $g)
                                <option value="{{ $g }}">{{ $g }}</option>
                            @endforeach
                        </select>
                    @else
                    <input class="input @if ($dir) num @endif" id="s-{{ $field }}" type="{{ $type }}" @if ($dir) dir="ltr" @endif
                        wire:model="{{ $field }}" @error($field) aria-invalid="true" @enderror aria-describedby="e-{{ $field }}">
                    @endif
                    <span class="error" id="e-{{ $field }}">@error($field){{ $message }}@enderror</span>
                </div>
            @endforeach
        </div>
        <p class="muted small">{{ __('merchant.store.contact_hint') }}</p>
        <div class="pactions">
            <button class="btn" type="submit" data-confirm="{{ __('confirm.save') }}" wire:loading.attr="disabled">{{ __('admin.save') }}</button>
            <x-form-discard />
        </div>
    </form>

    {{-- b. Changed by a request to the super admin (part 3.6 b). --}}
    <section class="pbox">
        <div class="phead">
            <h2>{{ __('merchant.store.reviewed') }}</h2>
            <a class="btn line" href="{{ route('merchant.store.changes') }}">{{ $pending ? __('merchant.changes.edit_request') : __('merchant.changes.new_request') }}</a>
        </div>
        <p class="muted small">{{ __('merchant.store.reviewed_hint') }}</p>

        @if ($pending)
            <p class="note">{{ __('merchant.changes.waiting', ['date' => $pending->updated_at->display()->format('Y-m-d')]) }}</p>
            @include('livewire.merchant.partials.change-rows', ['request' => $pending, 'merchant' => $merchant])
            <div class="pactions">
                <button class="btn line" type="button" wire:click="withdraw" data-confirm="{{ __('merchant.changes.withdraw_confirm') }}">{{ __('merchant.changes.withdraw') }}</button>
            </div>
        @elseif ($rejected)
            <p class="preason"><strong>{{ __('merchant.changes.rejected') }}:</strong> {{ $rejected->rejection_reason }}</p>
        @endif

        <dl class="pdl">
            <div><dt>{{ __('admin.merchants.trade_name') }}</dt><dd>{{ $merchant->trade_name }}</dd></div>
            <div><dt>{{ __('admin.merchants.cr_number') }}</dt><dd><bdi class="num">{{ $merchant->cr_number }}</bdi></dd></div>
            <div><dt>{{ __('admin.merchants.iban') }}</dt><dd><bdi class="num">{{ $merchant->iban }}</bdi></dd></div>
            <div><dt>{{ __('admin.merchants.tax') }}</dt><dd>{{ $merchant->tax_enabled ? __('admin.merchants.tax_on') : __('admin.merchants.tax_off') }}</dd></div>
            @if ($merchant->vat_number)
                <div><dt>{{ __('admin.merchants.vat_number') }}</dt><dd><bdi class="num">{{ $merchant->vat_number }}</bdi></dd></div>
            @endif
        </dl>

        <h3>{{ __('admin.merchants.files') }}</h3>
        <ul class="plist">
            @foreach ($documents as $d)
                <li><span>{{ __('admin.documents.'.$d->type->value) }}: <bdi>{{ $d->original_name }}</bdi></span></li>
            @endforeach
        </ul>
    </section>
</div>
