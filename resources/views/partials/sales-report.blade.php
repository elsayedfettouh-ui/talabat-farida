{{--
    The sales report form and table, for both panels (docs/06-orders.md, parts 9 and 10).
    $report from App\Orders\SalesReport::build; $bad: the dates are wrong; $merchantColumn: show the merchant names.
--}}
<div class="ptools pfilters">
    <label>{{ __('panel.report.from') }} <input class="input" type="date" wire:model.live="from"></label>
    <label>{{ __('panel.report.to') }} <input class="input" type="date" wire:model.live="to"></label>
</div>
<p class="muted small">{{ __('panel.report.note') }}</p>

@if ($bad)
    <p class="error" role="alert">{{ __('panel.report.bad_range') }}</p>
@else
    <div class="ptable" wire:loading.class="loading">
        <table>
            <thead>
                <tr>
                    @if ($merchantColumn)<th>{{ __('panel.report.merchant') }}</th>@endif
                    <th>{{ __('panel.report.count') }}</th>
                    <th>{{ __('panel.report.sales') }}</th>
                    <th>{{ __('panel.report.tax') }}</th>
                    <th>{{ __('panel.report.shipping') }}</th>
                    <th>{{ __('panel.report.commission') }}</th>
                    <th>{{ __('panel.report.net') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr wire:key="r-{{ $row['merchant']->id }}">
                        @if ($merchantColumn)<td>{{ $row['merchant']->trade_name }}</td>@endif
                        <td class="num">{{ $row['count'] }}</td>
                        @foreach (\App\Orders\SalesReport::COLUMNS as $col)
                            <td class="nowrap"><x-amount :stored="$row[$col]" /></td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ $merchantColumn ? 7 : 6 }}" class="muted">{{ __('admin.none') }}</td></tr>
                @endforelse
            </tbody>
            @if ($merchantColumn && $report['rows'])
                <tfoot>
                    <tr>
                        <th>{{ __('panel.report.sum') }}</th>
                        <th class="num">{{ $report['sum']['count'] }}</th>
                        @foreach (\App\Orders\SalesReport::COLUMNS as $col)
                            <th class="nowrap"><x-amount :stored="$report['sum'][$col]" /></th>
                        @endforeach
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
@endif
