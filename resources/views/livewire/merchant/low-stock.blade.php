<div>
    <x-panel-back class="noprint" :href="route('merchant.reports')" :to="__('merchant.reports.title')" />
    <h1 tabindex="-1">{{ __('stock.low.title') }}</h1>
    <p class="muted small">{{ __('stock.low.note', ['threshold' => $threshold]) }}</p>
    @include('partials.report-tools', ['export' => $export, 'printTitle' => $table['title']])
    @include('partials.report-table')
</div>
