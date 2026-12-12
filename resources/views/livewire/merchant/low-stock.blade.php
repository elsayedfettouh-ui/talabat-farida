<div>
    <p class="crumbs noprint"><a class="link" href="{{ route('merchant.reports') }}">{{ __('merchant.reports.title') }}</a></p>
    <h1 tabindex="-1">{{ __('stock.low.title') }}</h1>
    <p class="muted small">{{ __('stock.low.note', ['threshold' => $threshold]) }}</p>
    @include('partials.report-tools', ['export' => $export, 'printTitle' => $table['title']])
    @include('partials.report-table')
</div>
