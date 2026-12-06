{{--
    The buyer's view of an order's shipments (docs/06-orders.md, part 8, D-126): each one with its
    own steps and dates, its cancel reason, its lines and shipping. Never the merchant's name (D-036).
    $order with merchantOrders.items.product.images loaded; $timeline: show the steps.
--}}
@php($many = $order->merchantOrders->count() > 1)
@foreach ($order->merchantOrders as $n => $part)
    @php($status = $part->status)
    @php($current = $status->step())
    <section class="ship">
        <div class="shiphead">
            <h2>{{ $many ? __('orders.shipment', ['n' => $n + 1]) : __('store.orders.products') }}</h2>
            <x-status-badge :status="$status->value" />
        </div>

        @if ($timeline && $current !== null)
            @php($dates = ['new' => $order->created_at, 'shipped' => $part->shipped_at, 'delivered' => $part->delivered_at])
            <ol class="tl">
                @foreach (\App\Enums\MerchantOrderStatus::STEPS as $i => $step)
                    <li @class(['done' => $i <= $current]) @if ($i === $current) aria-current="step" @endif>
                        <span class="dot">
                            @if ($i <= $current)
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg>
                            @endif
                        </span>
                        <div>
                            <strong>{{ $step->label() }}</strong>
                            <span class="small muted num">{{ $i <= $current && $dates[$step->value] ? $dates[$step->value]->display()->format('Y/m/d') : __('store.track.not_yet') }}</span>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif

        @if ($part->carrier || $part->tracking_number)
            {{-- The carrier and number the merchant wrote when shipping (D-145); no link, carriers differ. --}}
            <p class="small">{{ match (true) {
                $part->carrier && $part->tracking_number => __('payments.tracking.line', ['carrier' => $part->carrier, 'number' => $part->tracking_number]),
                (bool) $part->carrier => __('payments.tracking.carrier_only', ['carrier' => $part->carrier]),
                default => __('payments.tracking.number_only', ['number' => $part->tracking_number]),
            } }}</p>
        @endif

        @if ($status === \App\Enums\MerchantOrderStatus::Cancelled)
            <p class="note">{{ $part->cancelled_by === 'customer' ? __('orders.cancelled_by_buyer') : __('orders.cancel_reason', ['reason' => $part->cancel_reason]) }}</p>
        @endif

        @foreach ($part->items as $item)
            @php($path = $item->product?->images->first()?->path)
            <x-mini-line :name="$item->product_name" :label="$item->variant_name" :qty="$item->qty"
                :images="array_filter([\App\Support\ProductPicture::url($path)])" :art="\App\Support\ProductPicture::art($path) ?? 'basket'"
                :total="\App\Support\Money::fromStored($item->line_total)" />
        @endforeach
        <p class="shipfee small muted">{{ __('store.cart.shipping') }} <x-amount :stored="$part->shippingShown()" /></p>
    </section>
@endforeach
