{{--
    The sales reports for both panels (docs/16-reports.md, part 2): the view, the days and the table.
    $table from App\Reports\Tables::sales() or null when the days are wrong; $current: the view;
    $merchants: the stores to pick from (admin only, else null); $export; $lowUrl: the low stock list, or null.
--}}
<div class="ptools noprint">
    <div class="ptabs-row" role="tablist" aria-label="{{ __('panel.report.view') }}">
        @foreach (\App\Reports\Tables::VIEWS as $v)
            <button type="button" role="tab" aria-selected="{{ $current === $v ? 'true' : 'false' }}" wire:click="$set('view', '{{ $v }}')">{{ __('panel.report.views.'.$v) }}</button>
        @endforeach
    </div>
    <div class="pfilters">
        <label>{{ __('panel.report.from') }} <input class="input" type="date" wire:model.live="from"></label>
        <label>{{ __('panel.report.to') }} <input class="input" type="date" wire:model.live="to"></label>
        @if ($current === 'period')
            <label>{{ __('panel.report.by_label') }}
                <select class="input" wire:model.live="by">
                    @foreach (['day', 'month'] as $b)<option value="{{ $b }}">{{ __('panel.report.by.'.$b) }}</option>@endforeach
                </select>
            </label>
        @endif
        @if ($merchants && $current !== 'merchants')
            <label>{{ __('panel.report.merchant') }}
                <select class="input" wire:model.live="merchant">
                    <option value="">{{ __('panel.report.all_merchants') }}</option>
                    @foreach ($merchants as $m)<option value="{{ $m->id }}">{{ $m->trade_name }}</option>@endforeach
                </select>
            </label>
        @endif
        @if ($lowUrl)
            <a class="link" href="{{ $lowUrl }}">{{ __('panel.report.low_link') }}</a>
        @endif
    </div>
</div>
<p class="muted small noprint">{{ __('panel.report.note') }}</p>

@if (! $table)
    <p class="error" role="alert">{{ __('panel.report.bad_range') }}</p>
@else
    @include('partials.report-tools', ['export' => $export, 'printTitle' => $table['title']])
    @include('partials.report-table')
@endif
