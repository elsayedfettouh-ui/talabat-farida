<div>
    <h1 tabindex="-1">{{ __('returns.admin.title') }}</h1>

    <div class="ptools">
        <div class="ptabs-row" role="tablist">
            @foreach ([\App\Models\ReturnRequest::PENDING, \App\Models\ReturnRequest::APPROVED, \App\Models\ReturnRequest::REJECTED] as $t)
                <button type="button" role="tab" aria-selected="{{ $tab === $t ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $t }}')">
                    {{ __('returns.admin.tabs.'.$t) }} <span class="num">({{ $counts[$t] ?? 0 }})</span>
                </button>
            @endforeach
        </div>
    </div>

    @if ($rejecting)
        <form class="pbox preasonbox" wire:submit="reject" novalidate>
            <h2>{{ __('returns.admin.reject_title') }}</h2>
            <label for="reason" class="sr">{{ __('admin.reason') }}</label>
            <textarea class="input" id="reason" rows="3" wire:model="reason" maxlength="255" aria-describedby="reason-hint e-reason" @error('reason') aria-invalid="true" @enderror autofocus></textarea>
            <small class="muted" id="reason-hint">{{ __('returns.admin.reason_hint') }}</small>
            <span class="error" id="e-reason">@error('reason'){{ $message }}@enderror</span>
            <div class="pactions">
                <button class="btn" type="submit" data-confirm-danger data-confirm-yes="{{ __('returns.admin.reject') }}" data-confirm="{{ __('confirm.with_reason', ['action' => __('returns.admin.reject')]) }}" wire:loading.attr="disabled">{{ __('returns.admin.reject') }}</button>
                <button class="btn line" type="button" wire:click="cancel">{{ __('admin.cancel') }}</button>
            </div>
        </form>
    @endif

    <div class="ptable" wire:loading.class="loading">
        <table>
            <thead><tr>
                <th>{{ __('returns.admin.sent_at') }}</th>
                <th>{{ __('returns.admin.order') }}</th>
                <th>{{ __('returns.admin.shipment') }}</th>
                <th>{{ __('returns.admin.items') }}</th>
                <th>{{ __('returns.admin.reason') }}</th>
                <th>{{ __('returns.admin.delivered') }}</th>
                <th>{{ $tab === \App\Models\ReturnRequest::PENDING ? '' : __('returns.admin.decision') }}</th>
            </tr></thead>
            <tbody>
                @forelse ($requests as $r)
                    <tr wire:key="rr-{{ $r->id }}">
                        <td class="num nowrap">{{ $r->created_at->display()->format('Y-m-d H:i') }}</td>
                        <td><a class="link num" href="{{ route('admin.orders.show', $r->order->number) }}">{{ $r->order->number }}</a></td>
                        <td>{{ $r->part->merchant->trade_name }}</td>
                        <td>
                            @foreach ($r->part->items->whereIn('id', $r->items) as $item)
                                <div>{{ $item->product_name }}@if ($item->variant_name) — {{ $item->variant_name }}@endif <span class="num">× {{ $item->qty }}</span></div>
                            @endforeach
                        </td>
                        <td>{{ $r->reasonLabel() }}@if ($r->note)<br><small>{{ $r->note }}</small>@endif</td>
                        <td class="num nowrap">{{ $r->part->delivered_at?->display()->format('Y-m-d') }}</td>
                        <td>
                            @if ($r->status === \App\Models\ReturnRequest::PENDING)
                                <div class="prow-acts">
                                    @if ($inWindow($r))
                                        <button class="link" type="button" wire:click="approve({{ $r->id }})" data-confirm="{{ __('returns.admin.approve') }}؟" wire:loading.attr="disabled">{{ __('returns.admin.approve') }}</button>
                                    @else
                                        <span class="muted">{{ __('returns.admin.late') }}</span>
                                    @endif
                                    <button class="link danger" type="button" wire:click="startReject({{ $r->id }})">{{ __('returns.admin.reject') }}</button>
                                </div>
                            @else
                                <span class="num nowrap">{{ $r->decided_at?->display()->format('Y-m-d') }}</span> — {{ $r->admin?->name }}
                                @if ($r->reject_reason)<br><small>{{ $r->reject_reason }}</small>@endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">{{ __('admin.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $requests->links() }}
</div>
