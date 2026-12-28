{{--
    The buyer's view of an order's shipments (docs/06-orders.md, part 8, D-126): each one with its
    own steps and dates, its cancel reason, its lines and shipping. Never the merchant's name (D-036).
    $order with merchantOrders.items.product.images loaded; $timeline: show the steps;
    $afterSale: a delivered shipment offers a return request and ratings (docs/15-pre-launch.md, parts 29 and 30).
--}}
@php($many = $order->merchantOrders->count() > 1)
@foreach ($order->merchantOrders as $n => $part)
    @php($status = $part->status)
    @php($current = $status->step())
    <section class="ship">
        {{-- With one shipment the order status beside the number already says it (docs/17-redesign.md, part 12, D-306),
             and the "products" heading comes after the steps, over the products (docs/15-pre-launch.md, part 55, D-542). --}}
        @if ($many)
            <div class="shiphead">
                <h2>{{ __('orders.shipment', ['n' => $n + 1]) }}</h2>
                <x-status-badge :status="$status->value" />
            </div>
        @endif

        @if ($timeline && $current !== null)
            @php($dates = ['new' => $order->created_at, 'confirmed' => $part->confirmed_at, 'ready' => $part->ready_at, 'shipped' => $part->shipped_at, 'delivered' => $part->delivered_at])
            <ol class="tl">
                @foreach (\App\Enums\MerchantOrderStatus::STEPS as $i => $step)
                    {{-- A step done with no date: an order shipped before the packing step existed (part 50). --}}
                    <li @class(['done' => $i <= $current]) @if ($i === $current) aria-current="step" @endif>
                        <span class="dot">
                            @if ($i <= $current)
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg>
                            @endif
                        </span>
                        <div>
                            <strong>{{ $step->label() }}</strong>
                            <span class="small muted num">{{ $i <= $current ? $dates[$step->value]?->display()->format('Y/m/d') : __('store.track.not_yet') }}</span>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif

        @unless ($many)
            <div class="shiphead"><h2>{{ __('store.orders.products') }}</h2></div>
        @endunless

        @if ($status === \App\Enums\MerchantOrderStatus::Cancelled)
            <p class="note">{{ $part->cancelled_by === 'customer' ? __('orders.cancelled_by_buyer') : __('orders.cancel_reason', ['reason' => $part->shownCancelReason()]) }}</p>
        @endif

        @foreach ($part->items as $item)
            @php($path = $item->product?->images->first()?->path)
            <x-mini-line :name="$item->shownName()" :label="$item->shownVariant()" :qty="$item->qty"
                :images="array_filter([\App\Support\ProductPicture::smallUrl($path)])" :art="\App\Support\ProductPicture::art($path) ?? 'basket'"
                :total="\App\Support\Money::fromStored($item->line_total)" />
        @endforeach
        <p class="shipfee small muted">{{ __('store.cart.shipping') }} @if ($part->shipsFree()){{ __('store.free_shipping.free') }}@else<x-amount :stored="$part->shippingShown()" />@endif</p>
        @if (($afterSale ?? false) && $status === \App\Enums\MerchantOrderStatus::Delivered)
            <livewire:shipment-after-sale :number="$order->number" :part-id="$part->id" :key="'as-'.$part->id" />
        @endif
    </section>
@endforeach
