{{--
    A variant's item card for both panels (docs/16-reports.md, part 5.4): the "from / to" days and the table.
    $variant; $card from App\Stock\ItemCard::build() or null when the days are wrong; $forMerchant; $export.
--}}
<section class="pbox">
    <dl class="pdl">
        <div><dt>{{ __('stock.product') }}</dt><dd>{{ $variant->product->name }}</dd></div>
        @if ($variant->label())<div><dt>{{ __('stock.variant') }}</dt><dd>{{ $variant->label() }}</dd></div>@endif
        <div><dt>{{ __('stock.sku') }}</dt><dd><bdi>{{ $variant->sku }}</bdi></dd></div>
        @unless ($forMerchant)<div><dt>{{ __('stock.merchant') }}</dt><dd>{{ $variant->product->merchant->trade_name }}</dd></div>@endunless
        <div><dt>{{ __('stock.current') }}</dt><dd class="num"><strong>{{ $variant->qty }}</strong></dd></div>
    </dl>
    @if ($variant->trashed())<p class="note">{{ __('stock.deleted') }}</p>@endif
</section>

<div class="ptools pfilters noprint">
    <label>{{ __('panel.report.from') }} <input class="input" type="date" wire:model.live="from"></label>
    <label>{{ __('panel.report.to') }} <input class="input" type="date" wire:model.live="to"></label>
</div>

@if (! $card)
    <p class="error" role="alert">{{ __('panel.report.bad_range') }}</p>
@else
    @include('partials.report-tools', ['export' => $export, 'printTitle' => __('stock.title').': '.$variant->product->name.' '.$variant->label().' ('.$variant->sku.') — '.__('panel.report.from').' '.$from.' '.__('panel.report.to').' '.$to])
    <div class="ptable" wire:loading.class="loading">
        <table>
            <thead><tr>
                @foreach (['date', 'type', 'details', 'in', 'out', 'balance'] as $col)<th>{{ __('stock.columns.'.$col) }}</th>@endforeach
            </tr></thead>
            <tbody>
                <tr><td></td><td colspan="4">{{ __('stock.opening_line') }}</td><td class="num">{{ $card['opening'] }}</td></tr>
                @foreach ($card['rows'] as $m)
                    <tr wire:key="m-{{ $m->id }}">
                        <td class="num nowrap">{{ $m->created_at->display()->format('Y-m-d H:i') }}</td>
                        <td>{{ __('stock.types.'.$m->type) }}</td>
                        <td>{{ \App\Stock\ItemCard::details($m, $forMerchant) }}</td>
                        <td class="num">{{ $m->qty > 0 ? $m->qty : '' }}</td>
                        <td class="num">{{ $m->qty < 0 ? -$m->qty : '' }}</td>
                        <td class="num">{{ $m->balance }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><th></th><th colspan="2">{{ __('stock.closing_line') }}</th><th class="num">{{ $card['in'] }}</th><th class="num">{{ $card['out'] }}</th><th class="num">{{ $card['closing'] }}</th></tr>
            </tfoot>
        </table>
    </div>
@endif
