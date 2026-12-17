{{-- The trash (docs/15-pre-launch.md, part 33, D-470, D-471). --}}
<div>
    <h1 tabindex="-1">{{ __('trash.title') }}</h1>
    <p class="muted">{{ __('trash.intro') }}</p>

    <div class="ptools">
        <div class="ptabs-row" role="tablist">
            @foreach (\App\Livewire\Admin\Trash::TABS as $t)
                <button type="button" role="tab" aria-selected="{{ $tab === $t ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $t }}')">
                    {{ __('trash.tabs.'.$t) }} <span class="num">({{ $counts[$t] }})</span>
                </button>
            @endforeach
        </div>
    </div>

    @if ($error)
        <p class="error" role="alert">{{ $error }}</p>
    @endif

    <div class="ptable" wire:loading.class="loading">
        <table>
            <thead><tr>
                <th>{{ __('trash.cols.name') }}</th>
                @if ($tab === 'products' || $tab === 'payouts')<th>{{ __('trash.cols.merchant') }}</th>@endif
                @if ($tab === 'products')<th>{{ __('trash.cols.category') }}</th>@endif
                <th>{{ __('trash.cols.deleted_at') }}</th>
                <th>{{ __('trash.cols.actions') }}</th>
            </tr></thead>
            <tbody>
                @forelse ($items as $item)
                    @php($label = match ($tab) {
                        'categories' => $item->name,
                        'coupons' => $item->code,
                        'payouts' => __('admin.payouts.directions.'.$item->direction).' — '.\App\Support\Money::fromStored($item->amount).' — '.$item->paid_on->format('Y-m-d'),
                        default => $item->name,
                    })
                    <tr wire:key="t-{{ $tab }}-{{ $item->id }}">
                        <td>
                            @if ($tab === 'coupons')<bdi class="num">{{ $item->code }}</bdi> <span class="small muted">{{ $item->shown() }}</span>
                            @elseif ($tab === 'categories'){{ $item->name }} <span class="small muted" dir="ltr">/c/{{ $item->slug }}</span>
                            @elseif ($tab === 'payouts'){{ $label }}@if ($item->reference)<br><small class="muted">{{ $item->reference }}</small>@endif
                            @else{{ $item->name }}
                            @endif
                        </td>
                        @if ($tab === 'products' || $tab === 'payouts')
                            <td>{{ $item->merchant?->trade_name }}@if ($item->merchant?->trashed()) <span class="small muted">({{ __('trash.gone') }})</span>@endif</td>
                        @endif
                        @if ($tab === 'products')
                            <td>{{ $item->category?->name }}@if ($item->category?->trashed()) <span class="small muted">({{ __('trash.gone') }})</span>@endif</td>
                        @endif
                        <td class="num nowrap">{{ $item->deleted_at->display()->format('Y-m-d H:i') }}</td>
                        <td class="nowrap">
                            <button class="link" type="button" wire:click="restore('{{ $tab }}', {{ $item->id }})"
                                data-confirm="{{ __('trash.restore_confirm', ['name' => $label]) }}" data-confirm-yes="{{ __('trash.restore') }}">{{ __('trash.restore') }}</button>
                            @if ($tab === 'coupons' || ($tab === 'categories' && ! ($productsByCategory[$item->id] ?? 0)))
                                <button class="link danger" type="button" wire:click="purge('{{ $tab }}', {{ $item->id }})"
                                    data-confirm-danger data-confirm-yes="{{ __('trash.purge') }}" data-confirm="{{ __('trash.purge_confirm', ['name' => $label]) }}">{{ __('trash.purge') }}</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">{{ __('trash.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $items->links() }}
</div>
