<div>
    <h1 tabindex="-1">{{ __('stock.requests.title') }}</h1>

    <div class="ptools">
        <div class="ptabs-row" role="tablist">
            @foreach ([\App\Models\StockRequest::PENDING, \App\Models\StockRequest::APPROVED, \App\Models\StockRequest::REJECTED] as $t)
                <button type="button" role="tab" aria-selected="{{ $tab === $t ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $t }}')">
                    {{ __('stock.requests.tabs.'.$t) }} <span class="num">({{ $counts[$t] ?? 0 }})</span>
                </button>
            @endforeach
        </div>
    </div>

    @if ($rejecting)
        <form class="pbox preasonbox" wire:submit="reject" novalidate>
            <h2>{{ __('stock.requests.reject_title') }}</h2>
            <label for="reason" class="sr">{{ __('admin.reason') }}</label>
            <textarea class="input" id="reason" rows="3" wire:model="reason" maxlength="255" aria-describedby="reason-hint e-reason" @error('reason') aria-invalid="true" @enderror autofocus></textarea>
            <small class="muted" id="reason-hint">{{ __('admin.reason_hint') }}</small>
            <span class="error" id="e-reason">@error('reason'){{ $message }}@enderror</span>
            <div class="pactions">
                <button class="btn" type="submit" data-confirm-danger data-confirm-yes="{{ __('stock.requests.reject') }}" data-confirm="{{ __('confirm.with_reason', ['action' => __('stock.requests.reject')]) }}" wire:loading.attr="disabled">{{ __('stock.requests.reject') }}</button>
                <button class="btn line" type="button" wire:click="cancel">{{ __('admin.cancel') }}</button>
            </div>
        </form>
    @endif

    <div class="ptable" wire:loading.class="loading">
        <table>
            <thead><tr>
                <th>{{ __('stock.requests.sent_at') }}</th>
                <th>{{ __('stock.merchant') }}</th>
                <th>{{ __('stock.product') }}</th>
                <th>{{ __('stock.sku') }}</th>
                <th>{{ __('stock.current') }}</th>
                <th>{{ __('stock.requests.request') }}</th>
                <th>{{ __('stock.add.reason') }}</th>
                <th>{{ __('stock.requests.by') }}</th>
                <th>{{ $tab === \App\Models\StockRequest::PENDING ? '' : __('stock.requests.decision') }}</th>
            </tr></thead>
            <tbody>
                @forelse ($requests as $r)
                    <tr wire:key="sr-{{ $r->id }}">
                        <td class="num nowrap">{{ $r->created_at->display()->format('Y-m-d H:i') }}</td>
                        <td>{{ $r->variant->product->merchant->trade_name }}</td>
                        <td><a class="link" href="{{ route('admin.stock', $r->product_variant_id) }}">{{ $r->variant->product->name }} {{ $r->variant->label() }}</a></td>
                        <td class="nowrap"><bdi>{{ $r->variant->sku }}</bdi></td>
                        <td class="num">{{ $r->variant->qty }}</td>
                        <td>{{ __('stock.types.'.$r->type) }} <span class="num">{{ $r->qty }}</span></td>
                        <td>{{ $r->reason }}</td>
                        <td>{{ $r->merchantUser?->name }}</td>
                        <td>
                            @if ($r->status === \App\Models\StockRequest::PENDING)
                                <div class="prow-acts">
                                    <button class="link" type="button" wire:click="approve({{ $r->id }})" data-confirm="{{ __('confirm.stock_approve') }}" wire:loading.attr="disabled">{{ __('stock.requests.approve') }}</button>
                                    <button class="link danger" type="button" wire:click="startReject({{ $r->id }})">{{ __('stock.requests.reject') }}</button>
                                </div>
                            @else
                                <span class="num nowrap">{{ $r->decided_at?->display()->format('Y-m-d') }}</span> — {{ $r->admin?->name }}
                                @if ($r->reject_reason)<br><small>{{ $r->reject_reason }}</small>@endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="muted">{{ __('admin.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $requests->links() }}
</div>
