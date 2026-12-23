<div>
    <h1 tabindex="-1">{{ __('admin.shipping.title') }}</h1>
    <p class="muted small">{{ __('admin.shipping.weight_hint', ['kg' => $baseKg]) }}</p>
    <p class="muted small">{{ __('admin.shipping.hint') }} @may('primary')<a class="link" href="{{ route('admin.settings') }}" wire:navigate>{{ __('admin.nav.settings') }}</a>@endmay</p>

    <div class="ptable">
        <table>
            <thead>
                <tr>
                    <th>{{ __('admin.shipping.name') }}</th>
                    <th>{{ __('admin.shipping.fee') }}</th>
                    <th>{{ __('admin.shipping.extra') }}</th>
                    <th>{{ __('admin.shipping.days') }}</th>
                    <th>{{ __('admin.shipping.open') }}</th>
                    <th><span class="sr">{{ __('admin.shipping.edit') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($governorates as $g)
                    <tr wire:key="g-{{ $g->id }}">
                        @if ($editing === $g->id)
                            <td>{{ $g->name }}</td>
                            <td>
                                <input class="input num" id="g-fee" type="text" inputmode="decimal" dir="ltr" wire:model="shipping_fee" aria-label="{{ __('admin.shipping.fee') }}" aria-describedby="e-g-fee" @error('shipping_fee') aria-invalid="true" @enderror>
                                <span class="error" id="e-g-fee">@error('shipping_fee'){{ $message }}@enderror</span>
                            </td>
                            <td>
                                <input class="input num" id="g-extra" type="text" inputmode="decimal" dir="ltr" wire:model="extra_kg_fee" aria-label="{{ __('admin.shipping.extra') }}" aria-describedby="e-g-extra" @error('extra_kg_fee') aria-invalid="true" @enderror>
                                <span class="error" id="e-g-extra">@error('extra_kg_fee'){{ $message }}@enderror</span>
                            </td>
                            <td>
                                <input class="input" id="g-days" type="text" maxlength="50" wire:model="delivery_days" placeholder="{{ __('admin.shipping.days_example') }}" aria-label="{{ __('admin.shipping.days') }}" aria-describedby="e-g-days" @error('delivery_days') aria-invalid="true" @enderror>
                                <span class="error" id="e-g-days">@error('delivery_days'){{ $message }}@enderror</span>
                            </td>
                            <td><label class="check"><input type="checkbox" wire:model="is_active"> {{ __('admin.shipping.open') }}</label></td>
                            <td class="nowrap">
                                <button class="btn small" type="button" data-confirm="{{ __('confirm.save') }}" wire:click="save" wire:loading.attr="disabled">{{ __('admin.save') }}</button>
                                <button class="link" type="button" wire:click="cancel">{{ __('admin.cancel') }}</button>
                            </td>
                        @else
                            <td>{{ $g->name }}</td>
                            <td class="num"><x-amount :stored="$g->shipping_fee" /></td>
                            <td class="num"><x-amount :stored="$g->extra_kg_fee" /></td>
                            <td>{{ $g->delivery_days ?? '—' }}</td>
                            <td>{{ $g->is_active ? __('admin.shipping.is_open') : __('admin.shipping.is_closed') }}</td>
                            <td class="nowrap"><button class="link" type="button" wire:click="edit({{ $g->id }})">{{ __('admin.shipping.edit') }}</button></td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
