{{-- The merchant's own shipping prices, like the admin's shipping page (docs/14-egypt.md, part 5.1, D-511). --}}
<div>
    <h1 tabindex="-1">{{ __('merchant.shipping.title') }}</h1>
    <p class="muted small">{{ __('merchant.shipping.hint', ['kg' => $baseKg]) }}</p>
    @foreach ($limits as $key => $amount)
        <p class="muted small">{{ __('merchant.shipping.'.$key, ['amount' => $amount]) }}</p>
    @endforeach

    <div class="ptable">
        <table>
            <thead>
                <tr>
                    <th>{{ __('admin.shipping.name') }}</th>
                    <th>{{ __('admin.shipping.fee') }}</th>
                    <th>{{ __('admin.shipping.extra') }}</th>
                    <th>{{ __('admin.shipping.days') }}</th>
                    <th>{{ __('merchant.shipping.delivers') }}</th>
                    <th>{{ __('merchant.shipping.source') }}</th>
                    <th><span class="sr">{{ __('admin.shipping.edit') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as ['id' => $id, 'name' => $name, 'rate' => $rate])
                    <tr wire:key="g-{{ $id }}">
                        @if ($editing === $id)
                            @include('partials.shipping-edit', ['name' => $name, 'columns' => 7, 'open' => __('merchant.shipping.delivers')])
                        @else
                            <td>{{ $name }}</td>
                            @if ($rate->delivers)
                                <td class="num"><x-price :amount="\App\Support\Money::format($rate->feeMinor)" /></td>
                                <td class="num"><x-price :amount="\App\Support\Money::format($rate->extraKgMinor)" /></td>
                                <td>{{ $rate->days ?? '—' }}</td>
                            @else
                                <td>—</td><td>—</td><td>—</td>
                            @endif
                            <td>{{ $rate->delivers ? __('admin.yes') : __('admin.no') }}</td>
                            <td>{{ __($rate->own ? 'merchant.shipping.own' : 'merchant.shipping.store') }}</td>
                            <td class="nowrap">
                                <button class="link" type="button" wire:click="edit({{ $id }})">{{ __('admin.shipping.edit') }}</button>
                                @if ($rate->own)
                                    <button class="link" type="button" wire:click="useStore({{ $id }})" data-confirm="{{ __('merchant.shipping.use_store_confirm', ['name' => $name]) }}">{{ __('merchant.shipping.use_store') }}</button>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">{{ __('merchant.shipping.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
