<div>
    <h1 tabindex="-1">{{ __('merchant.payouts.title') }}</h1>
    @include('partials.payout-statement', ['merchantView' => true, 'title' => __('payments.payouts.statement'), 'export' => route('merchant.payouts.export', ['from' => $from, 'to' => $to])])

</div>
