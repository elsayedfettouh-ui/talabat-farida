{{--
    One shipment in a panel (docs/06-orders.md, parts 9 and 10): dates, lines with tax and
    commission, totals and the merchant's net. $part with items loaded; $order; $admin: the
    return reason shows in the admin panel only.
--}}
<dl class="pdl">
    <div><dt>{{ __('orders.status.new') }}</dt><dd class="num">{{ $order->created_at->display()->format('Y-m-d H:i') }}</dd></div>
    @if ($part->shipped_at)
        <div><dt>{{ __('orders.status.shipped') }}</dt><dd class="num">{{ $part->shipped_at->display()->format('Y-m-d H:i') }}</dd></div>
    @endif
    @if ($part->carrier)
        <div><dt>{{ __('payments.tracking.carrier') }}</dt><dd>{{ $part->carrier }}</dd></div>
    @endif
    @if ($part->tracking_number)
        <div><dt>{{ __('payments.tracking.number') }}</dt><dd><bdi>{{ $part->tracking_number }}</bdi></dd></div>
    @endif
    @if ($part->delivered_at)
        <div><dt>{{ __('orders.status.delivered') }}</dt><dd class="num">{{ $part->delivered_at->display()->format('Y-m-d H:i') }}</dd></div>
    @endif
    @if ($part->cancelled_at)
        <div><dt>{{ __('orders.status.cancelled') }}</dt><dd><span class="num">{{ $part->cancelled_at->display()->format('Y-m-d H:i') }}</span> — {{ __('orders.cancelled_by.'.$part->cancelled_by) }}</dd></div>
        @if ($part->cancel_reason)
            <div class="full"><dt>{{ __('orders.cancel_title') }}</dt><dd>{{ $part->cancel_reason }}</dd></div>
        @endif
    @endif
    @if ($part->returned_at)
        <div><dt>{{ __('orders.status.returned') }}</dt><dd class="num">{{ $part->returned_at->display()->format('Y-m-d H:i') }}</dd></div>
        @if ($admin && $part->return_reason)
            <div class="full"><dt>{{ __('orders.return_title') }}</dt><dd>{{ $part->return_reason }}</dd></div>
        @endif
    @endif
</dl>

<div class="ptable">
    <table>
        <thead>
            <tr>
                <th>{{ __('panel.orders.item') }}</th>
                <th>{{ __('panel.orders.sku') }}</th>
                <th>{{ __('panel.orders.qty') }}</th>
                <th>{{ __('panel.orders.unit') }}</th>
                <th>{{ __('panel.orders.tax') }}</th>
                <th>{{ __('panel.orders.commission') }}</th>
                <th>{{ __('panel.orders.line_total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($part->items as $item)
                <tr>
                    <td>{{ $item->product_name }}@if ($item->variant_name) <span class="muted">— {{ $item->variant_name }}</span>@endif</td>
                    <td><bdi>{{ $item->sku }}</bdi></td>
                    <td class="num">{{ $item->qty }}</td>
                    <td class="nowrap"><x-amount :stored="$item->unitShown()" /></td>
                    <td class="nowrap"><x-amount :stored="$item->tax_amount" /></td>
                    <td class="nowrap"><x-amount :stored="$item->commission_amount" /></td>
                    <td class="nowrap"><x-amount :stored="$item->line_total" /></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<dl class="psums">
    <dt>{{ __('panel.orders.subtotal') }}</dt><dd><x-amount :stored="$part->subtotal" /></dd>
    <dt>{{ __('panel.orders.shipping') }}</dt><dd><x-amount :stored="$part->shipping_fee" /></dd>
    <dt>{{ __('panel.orders.tax') }}</dt><dd><x-amount :stored="$part->tax_total" /></dd>
    <dt><strong>{{ __('panel.orders.total') }}</strong></dt><dd><strong><x-amount :stored="$part->total" /></strong></dd>
    <dt>{{ __('panel.orders.commission') }}</dt><dd><x-amount :stored="$part->commission_total" /></dd>
    <dt><strong>{{ __('panel.orders.net') }}</strong></dt><dd><strong><x-amount :stored="$part->net()" /></strong></dd>
</dl>
