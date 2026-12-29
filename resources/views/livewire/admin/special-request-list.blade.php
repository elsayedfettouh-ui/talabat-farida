{{-- What buyers asked the store to bring from the Gulf (docs/15-pre-launch.md, part 58, D-548). --}}
<div>
    <h1 tabindex="-1">{{ __('special.admin.title') }}</h1>

    <div class="ptools">
        <div class="ptabs-row" role="tablist">
            @foreach ($tabs as $t)
                @php($states = \App\Livewire\Admin\SpecialRequestList::TABS[$t])
                <button type="button" role="tab" aria-selected="{{ $current === $t ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $t }}')">
                    {{ __('special.admin.tabs.'.$t) }}@if ($states) <span class="num">({{ collect($states)->sum(fn ($s) => $counts[$s->value] ?? 0) }})</span>@endif
                </button>
            @endforeach
        </div>
        <div class="pfilters">
            <label class="psearch">
                <span class="sr">{{ __('admin.search') }}</span>
                <input class="input" type="search" wire:model.live.debounce.400ms="q" placeholder="{{ __('special.admin.search') }}">
            </label>
        </div>
    </div>

    <div class="ptable" wire:loading.class="loading">
        <table>
            <thead><tr>
                <th>{{ __('admin.orders.number') }}</th>
                <th>{{ __('admin.status') }}</th>
                <th>{{ __('special.admin.item') }}</th>
                <th>{{ __('admin.date') }}</th>
                <th>{{ __('special.admin.buyer') }}</th>
                <th>{{ __('special.admin.phone') }}</th>
                <th>{{ __('special.admin.city') }}</th>
            </tr></thead>
            <tbody>
                @forelse ($requests as $r)
                    <tr wire:key="sr-{{ $r->id }}">
                        <td><a class="link num" href="{{ route('admin.requests.show', $r->number) }}">{{ $r->number }}</a></td>
                        <td><span class="pbadge o-{{ $r->status->colour() }}">{{ $r->status->label() }}</span>@if ($r->refundWaits())<br><span class="small muted">{{ __('special.admin.refund_waits', ['refund' => \App\Support\Money::fromStored($r->refund_due)]) }}</span>@endif</td>
                        <td style="min-width:200px;overflow-wrap:anywhere">{{ $r->title(70) }}</td>
                        <td class="num nowrap">{{ $r->created_at->display()->format('Y-m-d H:i') }}</td>
                        <td>{{ $r->name }}</td>
                        <td><bdi class="num">{{ $r->phone }}</bdi></td>
                        <td>{{ $r->city }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">{{ __('admin.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $requests->links() }}
</div>
