{{--
    An order laid out for printing (docs/06-orders.md, part 8, D-129): number, date, delivery,
    lines and totals with the tax inside. No merchant name and not titled "tax invoice".
    Used by the buyer and the admin panel, and by a merchant for their shipment ($only).
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ \App\Support\Language::dir() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('store.account.order_no') }} {{ $order->number }} | {{ __('store.name') }}</title>
    <x-icons />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="printpage">
    <main class="print">
        <header>
            <img class="brand" src="{{ asset('brand/logo.png') }}" alt="{{ __('store.name') }}" width="120" height="84">
            <h1>{{ __('store.account.order_no') }} <bdi class="num">{{ $order->number }}</bdi></h1>
            <p class="muted">{{ __('store.track.date') }} <bdi class="num">{{ $order->created_at->display()->format('Y/m/d H:i') }}</bdi></p>
        </header>
        <section>
            <h2>{{ __('store.checkout.delivery') }}</h2>
            <p>{{ $order->name }} — <bdi>{{ $order->phone }}</bdi><br>{{ $order->address() }}@if ($order->note)<br>{{ $order->note }}@endif</p>
            <p>{{ __('store.checkout.payment') }}: {{ $order->payment_method->label() }}</p>
        </section>
        {{-- A merchant prints their own shipment only ($only), without the other shipments or the order total (part 10). --}}
        @php($parts = isset($only) ? collect([$only]) : $order->merchantOrders)
        @php($many = ! isset($only) && $parts->count() > 1)
        @foreach ($parts as $n => $part)
            <section>
                <h2>{{ $many ? __('orders.shipment', ['n' => $n + 1]) : __('store.orders.products') }} — {{ $part->status->label() }}</h2>
                <table>
                    <thead><tr><th>{{ __('store.orders.item') }}</th><th>{{ __('store.product.sku') }}</th><th>{{ __('store.checkout.qty') }}</th><th>{{ __('store.orders.unit') }}</th><th>{{ __('store.cart.total') }}</th></tr></thead>
                    <tbody>
                        @foreach ($part->items as $item)
                            <tr>
                                <td>{{ $item->shownName() }}@if ($item->variant_name) — {{ $item->shownVariant() }}@endif</td>
                                <td><bdi>{{ $item->sku }}</bdi></td>
                                <td class="num">{{ $item->qty }}</td>
                                <td class="num">{{ \App\Support\Money::fromStored($item->unitShown()) }}</td>
                                <td class="num">{{ \App\Support\Money::fromStored($item->line_total) }}</td>
                            </tr>
                        @endforeach
                        <tr><td colspan="4">{{ __('store.cart.shipping') }}</td><td class="num">{{ $part->shipsFree() ? __('store.free_shipping.free') : \App\Support\Money::fromStored($part->shippingShown()) }}</td></tr>
                    </tbody>
                </table>
            </section>
        @endforeach
        <section class="sums">
            @if (isset($only))
                <dl>
                    <dt><strong>{{ __('panel.orders.total') }}</strong></dt><dd><x-amount :stored="$only->total" /></dd>
                    @if ($only->hasDiscount())
                        {{-- What the merchant collects after the coupon, which the store pays (docs/15-pre-launch.md, part 21.6). --}}
                        <dt><strong>{{ __('panel.orders.due') }}</strong></dt><dd><strong><x-amount :stored="$only->due()" /></strong></dd>
                    @endif
                    @if (\App\Support\Amount::milli($only->tax_total) > 0)
                        <dt class="small muted">{{ __('store.cart.tax_inside') }}</dt><dd class="small muted num">{{ \App\Support\Money::fromStored($only->tax_total) }}</dd>
                    @endif
                </dl>
            @else
                @include('partials.order-sums')
            @endif
            {{-- The store currency, like the amounts' symbol (D-328, D-073). --}}
            <p class="small muted">{{ __('store.orders.currency', ['currency' => \App\Support\Currency::name(\App\Support\Currency::code())]) }}</p>
        </section>
        <p class="noprint"><button class="btn" type="button" onclick="window.print()">{{ __('store.orders.print') }}</button></p>
    </main>
</body>
</html>
