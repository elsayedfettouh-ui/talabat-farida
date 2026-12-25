{{-- Buyers waiting for a product that ran out (docs/15-pre-launch.md, part 48, D-533).
     The WhatsApp link comes right after the number, so it shows on a phone without scrolling the table. --}}
<div>
    <h1 tabindex="-1">{{ __('alerts.admin.title') }}</h1>
    <p class="muted small">{{ __('alerts.admin.note') }}</p>
    @if ($phones)
        <p><strong>{{ __('alerts.admin.ready') }} <span class="num">{{ $phones }}</span></strong></p>
    @endif

    <div class="ptable" wire:loading.class="loading">
        <table>
            <thead><tr>
                <th>{{ __('alerts.admin.product') }}</th>
                <th>{{ __('alerts.admin.buyer') }}</th>
                <th><span class="sr">{{ __('admin.content.actions') }}</span></th>
                <th>{{ __('alerts.admin.stock') }}</th>
                <th>{{ __('alerts.admin.since') }}</th>
            </tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    @php($can = $ready->has($row->id))
                    <tr wire:key="sa-{{ $row->id }}">
                        <td>
                            @if ($row->variant->product->trashed()){{ $row->variant->product->name }}@else<a class="link" href="{{ \App\Stock\StockAlerts::url($row->variant) }}" target="_blank" rel="noopener">{{ $row->variant->product->name }}</a>@endif
                            @if ($row->variant->label()) <span class="muted small">{{ $row->variant->label() }}</span>@endif
                        </td>
                        <td class="nowrap">@if ($row->phone)<bdi class="num" dir="ltr">{{ $row->phone }}</bdi>@else{{ __('alerts.admin.google') }}@endif</td>
                        <td>
                            @if (! $row->phone)
                                <span class="muted small">{{ __('alerts.admin.auto') }}</span>
                            @elseif ($can)
                                <div class="prow-acts">
                                    <a class="link" href="{{ $message($row) }}" target="_blank" rel="noopener">{{ __('alerts.admin.whatsapp') }}</a>
                                    <button class="link" type="button" wire:click="done({{ $row->id }})" data-confirm="{{ __('confirm.alert_done') }}" wire:loading.attr="disabled">{{ __('alerts.admin.done') }}</button>
                                </div>
                            @else
                                <button class="link danger" type="button" wire:click="done({{ $row->id }})" data-confirm-danger data-confirm-yes="{{ __('confirm.delete') }}" data-confirm="{{ __('confirm.alert_remove') }}" wire:loading.attr="disabled">{{ __('alerts.admin.remove') }}</button>
                            @endif
                        </td>
                        <td class="num nowrap">{{ $row->variant->qty < 1 ? __('alerts.admin.out') : ($can ? $row->variant->qty : __('alerts.admin.hidden')) }}</td>
                        <td class="num nowrap">{{ $row->created_at->display()->format('Y-m-d') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">{{ __('admin.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>
