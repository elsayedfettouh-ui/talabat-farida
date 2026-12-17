<div>
    <h1 tabindex="-1">{{ __('merchant.orders.title') }}</h1>

    <div class="ptools">
        <div class="ptabs-row" role="tablist">
            @foreach (array_filter(\App\Enums\MerchantOrderStatus::cases(), fn ($s) => $s !== \App\Enums\MerchantOrderStatus::New) as $s)
                <button type="button" role="tab" aria-selected="{{ $current === $s ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $s->value }}')">
                    {{ $s->label() }} <span class="num">({{ $counts[$s->value] ?? 0 }})</span>
                </button>
            @endforeach
        </div>
        <label class="psearch">
            <span class="sr">{{ __('admin.search') }}</span>
            <input class="input" type="search" inputmode="numeric" wire:model.live.debounce.400ms="q" placeholder="{{ __('merchant.orders.search') }}">
        </label>
    </div>

    <div class="ptable" wire:loading.class="loading">
        <table>
            <thead>
                <tr>
                    {{-- Status and total next to the number, so phones see them without scrolling (docs/19-panels-redesign-2.md, part 7, D-379). --}}
                    <th>{{ __('merchant.orders.number') }}</th>
                    <th>{{ __('admin.status') }}</th>
                    <th>{{ __('panel.orders.total') }}</th>
                    <th>{{ __('admin.date') }}</th>
                    <th>{{ __('merchant.orders.city') }}</th>
                    <th>{{ __('merchant.orders.pieces') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($parts as $p)
                    <tr wire:key="mo-{{ $p->id }}">
                        <td><a class="link num" href="{{ route('merchant.orders.show', $p->order->number) }}">{{ $p->order->number }}</a></td>
                        <td><x-order-badge :status="$p->status" /></td>
                        <td class="nowrap"><x-amount :stored="$p->total" /></td>
                        <td class="num nowrap">{{ $p->order->created_at->display()->format('Y-m-d H:i') }}</td>
                        <td>{{ $p->order->city }}</td>
                        <td class="num">{{ (int) $p->pieces }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">{{ __('admin.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $parts->links() }}
</div>
