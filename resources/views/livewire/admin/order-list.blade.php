<div>
    <h1 tabindex="-1">{{ __('admin.orders.title') }}</h1>

    <div class="ptools">
        <div class="ptabs-row" role="tablist">
            @foreach ($tabs as $t)
                <button type="button" role="tab" aria-selected="{{ $current === $t ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $t }}')">{{ __('admin.orders.tabs.'.$t) }}</button>
            @endforeach
        </div>
        <div class="pfilters">
            <label class="psearch">
                <span class="sr">{{ __('admin.search') }}</span>
                <input class="input" type="search" wire:model.live.debounce.400ms="q" placeholder="{{ __('admin.orders.search') }}">
            </label>
            <label>
                <span class="sr">{{ __('admin.orders.merchant') }}</span>
                <select class="input" wire:model.live="merchant">
                    <option value="">{{ __('admin.orders.all_merchants') }}</option>
                    @foreach ($merchants as $m)
                        <option value="{{ $m->id }}">{{ $m->trade_name }}</option>
                    @endforeach
                </select>
            </label>
        </div>
    </div>

    <div class="ptable" wire:loading.class="loading">
        <table>
            <thead>
                <tr>
                    <th>{{ __('admin.orders.number') }}</th>
                    <th>{{ __('admin.date') }}</th>
                    <th>{{ __('admin.orders.buyer') }}</th>
                    <th>{{ __('admin.orders.phone') }}</th>
                    <th>{{ __('admin.orders.shipments') }}</th>
                    <th>{{ __('admin.orders.total') }}</th>
                    <th>{{ __('admin.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $o)
                    <tr wire:key="o-{{ $o->id }}">
                        <td><a class="link num" href="{{ route('admin.orders.show', $o->number) }}">{{ $o->number }}</a></td>
                        <td class="num nowrap">{{ $o->created_at->display()->format('Y-m-d H:i') }}</td>
                        <td>{{ $o->name }}</td>
                        <td><bdi class="num">{{ $o->phone }}</bdi></td>
                        <td class="num">{{ $o->merchant_orders_count }}</td>
                        <td class="nowrap"><x-amount :stored="$o->total" /></td>
                        <td><x-order-badge :status="$o->status()" />@if ($o->payment_status !== \App\Enums\PaymentStatus::OnDelivery)<br><small class="muted">{{ $o->payment_status->label() }}</small>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">{{ __('admin.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
</div>
