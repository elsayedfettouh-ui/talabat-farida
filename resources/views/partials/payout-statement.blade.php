{{--
    A merchant's statement (docs/07-payments-shipping.md, parts 10 and 11): the balance, what still
    waits for the return window, the shipments counted and the money moved. Shared by both panels.
    $statement from App\Payments\Payouts::statement(); $merchantView: worded for the merchant.
--}}
@php($balance = \App\Support\Amount::milli($statement['balance']))
<section class="pbox">
    <dl class="psums">
        <dt><strong>{{ $balance < 0 ? __($merchantView ? 'payments.payouts.you_owe' : 'payments.payouts.owes') : __($merchantView ? 'payments.payouts.owed_to_you' : 'payments.payouts.owed') }}</strong></dt>
        <dd><strong><x-amount :stored="\App\Support\Amount::stored(abs($balance))" /></strong></dd>
        <dt>{{ __('payments.payouts.waiting') }}</dt><dd><x-amount :stored="$statement['waiting']" /></dd>
        <dt>{{ __('payments.payouts.earned') }}</dt><dd><x-amount :stored="$statement['earned']" /></dd>
        <dt>{{ __('payments.payouts.sent') }}</dt><dd><x-amount :stored="$statement['sent']" /></dd>
        <dt>{{ __('payments.payouts.received') }}</dt><dd><x-amount :stored="$statement['received']" /></dd>
    </dl>
    <p class="small muted">{{ __('payments.payouts.rule') }}</p>
</section>
