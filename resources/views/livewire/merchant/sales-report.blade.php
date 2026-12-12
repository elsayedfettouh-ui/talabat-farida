<div>
    <h1 tabindex="-1">{{ __('merchant.reports.title') }}</h1>
    @include('partials.sales-report', ['merchants' => null, 'lowUrl' => route('merchant.low-stock')])
</div>
