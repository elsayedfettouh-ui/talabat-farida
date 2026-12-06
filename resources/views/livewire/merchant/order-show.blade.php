<div>
    <p class="crumbs"><a class="link" href="{{ route('merchant.orders', ['tab' => $part->status->value]) }}">{{ __('merchant.orders.title') }}</a></p>
    <div class="phead">
        <h1 tabindex="-1">{{ __('admin.orders.order_no') }} <bdi class="num">{{ $order->number }}</bdi></h1>
        <x-order-badge :status="$part->status" />
        <a class="btn line" href="{{ route('merchant.orders.print', $order->number) }}" target="_blank" rel="noopener">{{ __('merchant.orders.print') }}</a>
    </div>

    @error('state') <p class="error" role="alert">{{ $message }}</p> @enderror

    {{-- The merchant ships by themself, so they see the delivery details (part 10). --}}
    <section class="pbox">
        <h2>{{ __('panel.orders.delivery') }}</h2>
        <dl class="pdl">
            <div><dt>{{ __('admin.orders.fields.name') }}</dt><dd>{{ $order->name }}</dd></div>
            <div><dt>{{ __('admin.orders.fields.phone') }}</dt><dd><bdi class="num">{{ $order->phone }}</bdi></dd></div>
            <div class="full"><dt>{{ __('admin.orders.address') }}</dt><dd>{{ $order->address() }}</dd></div>
            @if ($order->note)
                <div class="full"><dt>{{ __('panel.orders.note') }}</dt><dd class="pre">{{ $order->note }}</dd></div>
            @endif
            {{-- Paid or cash on delivery only; card details and refunds stay with the super admin (docs/07-payments-shipping.md, part 14). --}}
            <div><dt>{{ __('panel.orders.payment') }}</dt><dd>{{ $order->payment_method === \App\Enums\PaymentMethod::Cod ? $order->payment_method->label() : __('payments.status.paid') }}</dd></div>
        </dl>
    </section>

    <section class="pbox">
        <h2>{{ __('merchant.orders.shipment') }}</h2>
        @include('partials.panel-shipment', ['admin' => false])
        @if ($canMove)
            @include('livewire.partials.shipment-actions', ['who' => \App\Orders\Transitions::MERCHANT])
        @endif
    </section>
</div>
