<div>
    <h1 tabindex="-1">{{ __('ratings.admin.title') }}</h1>

    <div class="ptools">
        <div class="ptabs-row" role="tablist">
            @foreach ([\App\Models\ProductRating::PENDING, \App\Models\ProductRating::APPROVED, \App\Models\ProductRating::REJECTED] as $t)
                <button type="button" role="tab" aria-selected="{{ $tab === $t ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $t }}')">
                    {{ __('ratings.admin.tabs.'.$t) }} <span class="num">({{ $counts[$t] ?? 0 }})</span>
                </button>
            @endforeach
        </div>
    </div>

    <div class="ptable" wire:loading.class="loading">
        <table>
            <thead><tr>
                <th>{{ __('ratings.admin.sent_at') }}</th>
                <th>{{ __('ratings.admin.product') }}</th>
                <th>{{ __('ratings.admin.stars') }}</th>
                <th>{{ __('ratings.admin.comment') }}</th>
                <th>{{ __('ratings.admin.name') }}</th>
                <th>{{ __('ratings.admin.order') }}</th>
                <th>{{ __('ratings.admin.decision') }}</th>
            </tr></thead>
            <tbody>
                @forelse ($ratings as $r)
                    <tr wire:key="pr-{{ $r->id }}">
                        <td class="num nowrap">{{ $r->created_at->display()->format('Y-m-d H:i') }}</td>
                        <td>@if ($r->product && ! $r->product->trashed())<a class="link" href="{{ url('/products/'.$r->product_id) }}" target="_blank" rel="noopener">{{ $r->product->name }}</a>@else{{ $r->product?->name }}@endif</td>
                        <td class="num nowrap">{{ $r->stars }} / 5</td>
                        <td>{{ $r->comment }}</td>
                        <td>{{ $r->name ?? '—' }}</td>
                        <td>@may('orders')<a class="link num" href="{{ route('admin.orders.show', $r->order->number) }}">{{ $r->order->number }}</a>@else<span class="num">{{ $r->order->number }}</span>@endmay</td>
                        <td>
                            @if ($r->decided_at)
                                <span class="num nowrap">{{ $r->decided_at->display()->format('Y-m-d') }}</span> — {{ $r->admin?->name }}<br>
                            @endif
                            <div class="prow-acts">
                                @if ($r->status !== \App\Models\ProductRating::APPROVED)
                                    <button class="link" type="button" wire:click="approve({{ $r->id }})" data-confirm="{{ __('confirm.rating_publish') }}" wire:loading.attr="disabled">{{ __('ratings.admin.approve') }}</button>
                                @endif
                                @if ($r->status !== \App\Models\ProductRating::REJECTED)
                                    <button class="link danger" type="button" wire:click="reject({{ $r->id }})" data-confirm-danger data-confirm-yes="{{ __('confirm.rating_reject_yes') }}" data-confirm="{{ __('confirm.rating_reject') }}" wire:loading.attr="disabled">{{ __('ratings.admin.reject') }}</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">{{ __('admin.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $ratings->links() }}
</div>
