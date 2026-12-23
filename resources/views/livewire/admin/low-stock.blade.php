<div>
    @may('money')
        <p class="crumbs noprint"><a class="link" href="{{ route('admin.reports') }}">{{ __('admin.reports.title') }}</a></p>
    @endmay
    <h1 tabindex="-1">{{ __('stock.low.title') }}</h1>
    <p class="muted small">{{ __('stock.low.note', ['threshold' => $threshold]) }}</p>
    @if ($merchants)
        <div class="ptools pfilters noprint">
            <label>{{ __('panel.report.merchant') }}
                <select class="input" wire:model.live="merchant">
                    <option value="">{{ __('panel.report.all_merchants') }}</option>
                    @foreach ($merchants as $m)<option value="{{ $m->id }}">{{ $m->trade_name }}</option>@endforeach
                </select>
            </label>
        </div>
    @endif
    @include('partials.report-tools', ['export' => $export, 'printTitle' => $table['title']])
    @include('partials.report-table')
</div>
