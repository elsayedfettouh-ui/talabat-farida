<div>
    <h1 tabindex="-1">{{ __('admin.reports.title') }}</h1>
    @include('partials.sales-report', ['lowUrl' => \App\Http\Middleware\AdminCan::may('store') ? route('admin.low-stock') : null])
</div>
