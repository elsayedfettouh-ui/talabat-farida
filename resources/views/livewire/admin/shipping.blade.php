<div>
    <h1 tabindex="-1">{{ __('admin.shipping.title') }}</h1>
    <p class="muted small">{{ __('admin.shipping.weight_hint', ['kg' => $baseKg]) }}</p>
    <p class="muted small">{{ __('admin.shipping.hint') }} @may('primary'){{ __('admin.shipping.hint_settings') }} <a class="link" href="{{ route('admin.settings') }}" wire:navigate>{{ __('admin.nav.settings') }}</a>@endmay</p>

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
                            @include('partials.shipping-edit', ['name' => $g->name, 'columns' => 6, 'open' => __('admin.shipping.open')])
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
