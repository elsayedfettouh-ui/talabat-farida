{{--
    A merchant's statement as a ledger, for both panels (docs/16-reports.md, part 4): the balance now, what of
    it is still in the return window, then the "from / to" days and their lines.
    $statement from App\Payments\Payouts::statement() with the days, or null when they are wrong; $total: the
    statement with no days; $merchantView: worded for the merchant; $export: the Excel address; $title: the print line.
--}}
@php
    $you = $merchantView ? '_you' : '';
    $balance = \App\Support\Amount::milli($total['balance']);
    $side = fn (string $stored) => \App\Support\Amount::milli($stored) === 0 ? '' : __('payments.payouts.side.'.(\App\Support\Amount::milli($stored) < 0 ? 'debit' : 'credit').$you);
    // A staff account without the orders permission sees the order numbers without links.
    $links = ! $merchantView || \App\Http\Middleware\MerchantCan::allows(auth('merchant')->user(), 'orders');
    $abs = fn (string $stored) => \App\Support\Amount::stored(abs(\App\Support\Amount::milli($stored)));
@endphp
<section class="pbox">
    <dl class="psums">
        <dt><strong>{{ $balance < 0 ? __($merchantView ? 'payments.payouts.you_owe' : 'payments.payouts.owes') : __($merchantView ? 'payments.payouts.owed_to_you' : 'payments.payouts.owed') }}</strong></dt>
        <dd><strong><x-amount :stored="$abs($total['balance'])" /></strong></dd>
    </dl>
    @if (\App\Support\Amount::milli($total['waiting']) !== 0)
        <p class="small">{{ __('payments.payouts.in_window', ['amount' => \App\Support\Money::fromStored($abs($total['waiting']))]) }}</p>
    @endif
    <p class="small muted">{{ __('payments.payouts.rule') }}</p>
</section>

<section class="pbox">
    <h2>{{ __('payments.payouts.statement') }}</h2>
    <div class="ptools pfilters noprint">
        <label>{{ __('panel.report.from') }} <input class="input" type="date" wire:model.live="from"></label>
        <label>{{ __('panel.report.to') }} <input class="input" type="date" wire:model.live="to"></label>
    </div>

    @if (! $statement)
        <p class="error" role="alert">{{ __('panel.report.bad_range') }}</p>
    @else
        @include('partials.report-tools', ['export' => $export, 'printTitle' => $title.' — '.__('panel.report.from').' '.$from.' '.__('panel.report.to').' '.$to])
        <div class="ptable" wire:loading.class="loading">
            <table>
                <thead><tr>
                    <th>{{ __('payments.payouts.columns.date') }}</th>
                    <th>{{ __('payments.payouts.columns.details') }}</th>
                    <th>{{ __('payments.payouts.columns.debit'.$you) }}</th>
                    <th>{{ __('payments.payouts.columns.credit'.$you) }}</th>
                    <th>{{ __('payments.payouts.columns.balance') }}</th>
                </tr></thead>
                <tbody>
                    <tr>
                        <td></td><td colspan="3">{{ __('payments.payouts.opening_line') }}</td>
                        <td class="nowrap"><x-amount :stored="$abs($statement['opening'])" /> {{ $side($statement['opening']) }}</td>
                    </tr>
                    @foreach ($statement['rows'] as $i => $row)
                        <tr wire:key="l-{{ $i }}">
                            <td class="num nowrap">{{ $row['date'] }}</td>
                            <td>
                                @if ($row['part'] && $links && ($merchantView || \App\Http\Middleware\AdminCan::may('orders')))
                                    <a class="link" href="{{ $merchantView ? route('merchant.orders.show', $row['part']->order->number) : route('admin.orders.show', $row['part']->order->number) }}">{{ \App\Payments\Payouts::details($row, $merchantView) }}</a>
                                @else
                                    {{ \App\Payments\Payouts::details($row, $merchantView) }}
                                @endif
                            </td>
                            <td class="nowrap">@if ($row['debit'])<x-amount :stored="$row['debit']" />@endif</td>
                            <td class="nowrap">@if ($row['credit'])<x-amount :stored="$row['credit']" />@endif</td>
                            <td class="nowrap"><x-amount :stored="$abs($row['balance'])" /> {{ $side($row['balance']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th></th><th>{{ __('payments.payouts.closing_line') }}</th>
                        <th class="nowrap"><x-amount :stored="$statement['debit']" /></th>
                        <th class="nowrap"><x-amount :stored="$statement['credit']" /></th>
                        <th class="nowrap"><x-amount :stored="$abs($statement['closing'])" /> {{ $side($statement['closing']) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</section>
