{{--
    One shipment in a panel (docs/06-orders.md, parts 9 and 10): dates, lines with tax and
    commission, totals and the merchant's net. $part with items loaded; $order; $admin: the
    return reason shows in the admin panel only.
--}}
{{-- In the admin panel the commission and the net need "money" (docs/08-admin.md, part 6.1, D-509). --}}
@php($money = ! $admin || \App\Http\Middleware\AdminCan::may('money'))
<dl class="pdl">
    <div><dt>{{ __('orders.status.new') }}</dt><dd class="num">{{ $order->created_at->display()->format('Y-m-d H:i') }}</dd></div>
    @if ($part->ready_at)
        <div><dt>{{ __('orders.status.ready') }}</dt><dd class="num">{{ $part->ready_at->display()->format('Y-m-d H:i') }}</dd></div>
    @endif
    @if ($part->shipped_at)
        <div><dt>{{ __('orders.status.shipped') }}</dt><dd class="num">{{ $part->shipped_at->display()->format('Y-m-d H:i') }}</dd></div>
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
                @if ($money)<th>{{ __('panel.orders.commission') }}</th>@endif
                <th>{{ __('panel.orders.line_total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($part->items as $item)
                <tr>
                    <td>{{ $item->product_name }}@if ($item->variant_name) <span class="muted">— {{ $item->variant_name }}</span>@endif</td>
                    <td class="nowrap"><bdi>{{ $item->sku }}</bdi></td>
                    <td class="num">{{ $item->qty }}</td>
                    <td class="nowrap"><x-amount :stored="$item->unitShown()" /></td>
                    <td class="nowrap"><x-amount :stored="$item->tax_amount" /></td>
                    @if ($money)<td class="nowrap"><x-amount :stored="$item->commission_amount" /></td>@endif
                    <td class="nowrap"><x-amount :stored="$item->line_total" /></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<dl class="psums">
    <dt>{{ __('panel.orders.subtotal') }}</dt><dd><x-amount :stored="$part->subtotal" /></dd>
    @if ($part->shipping_weight !== null)
        <dt>{{ __('panel.orders.ship_weight') }}</dt><dd class="num">{{ __('panel.orders.kg', ['kg' => rtrim(rtrim($part->shipping_weight, '0'), '.')]) }}</dd>
    @endif
    <dt>{{ __('panel.orders.shipping') }}</dt>
    @if ($part->shipsFree())
        {{-- Free for the buyer; when the merchant keeps the shipping, the store pays it in the statement (docs/15-pre-launch.md, part 23.5). --}}
        <dd>{{ __('panel.orders.ship_free') }}@if ($part->freeShippingOwed()) <span class="small muted">{{ __($admin ? 'panel.orders.ship_free_owed_admin' : 'panel.orders.ship_free_owed', ['amount' => \App\Support\Money::fromStored((string) $part->shipping_waived).' '.\App\Support\Currency::symbol()]) }}</span>@endif</dd>
    @else
        <dd><x-amount :stored="$part->shipping_fee" /></dd>
    @endif
    <dt>{{ __('panel.orders.tax') }}</dt><dd><x-amount :stored="$part->tax_total" /></dd>
    <dt><strong>{{ __('panel.orders.total') }}</strong></dt><dd><strong><x-amount :stored="$part->total" /></strong></dd>
    @if ($part->hasDiscount())
        {{-- The merchant collects less; the store pays the coupon's share back in the statement (docs/15-pre-launch.md, part 21.6). No code here. --}}
        <dt><strong>{{ __('panel.orders.due') }}</strong></dt><dd><strong><x-amount :stored="$part->due()" /></strong> <span class="small muted">{{ __('panel.orders.due_note', ['amount' => \App\Support\Money::fromStored((string) $part->discount)]) }}</span></dd>
    @elseif ($part->hasDeposit())
        <dt>{{ __('special.paid') }}</dt><dd>−<x-amount :stored="$part->deposit" /></dd>
        <dt><strong>{{ __('special.admin.due') }}</strong></dt><dd><strong><x-amount :stored="$part->due()" /></strong></dd>
    @endif
    @if ($money)
        <dt>{{ __('panel.orders.commission') }}</dt><dd><x-amount :stored="$part->commission_total" /></dd>
        <dt><strong>{{ __('panel.orders.net') }}</strong></dt><dd><strong><x-amount :stored="$part->net()" /></strong></dd>
    @endif
</dl>
