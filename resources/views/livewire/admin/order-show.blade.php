@php($many = $order->merchantOrders->count() > 1)
<div>
    <x-panel-back :href="route('admin.orders')" :to="__('admin.orders.title')" />
    <div class="phead">
        <h1 tabindex="-1">{{ __('admin.orders.order_no') }} <bdi class="num">{{ $order->number }}</bdi></h1>
        <x-order-badge :status="$order->status()" />
        <a class="btn line" href="{{ route('admin.orders.print', $order->number) }}" target="_blank" rel="noopener">{{ __('panel.orders.print') }}</a>
    </div>

    @error('state') <p class="error" role="alert">{{ $message }}</p> @enderror

    {{-- Confirm with the buyer before any merchant ships (docs/15-pre-launch.md, part 20.3). --}}
    @if ($confirm)
        <section class="pbox pconfirm" aria-labelledby="confirm-title">
            <h2 id="confirm-title">{{ __('orders.confirm.title') }}</h2>
            <p class="muted">{{ __('orders.confirm.hint') }}</p>
            <p @class(['phistory', 'danger' => $confirm['cancelled'] + $confirm['returned'] > 0])>
                @if ($confirm['all'] === 0)
                    {{ __('orders.confirm.history_none') }}
                @else
                    <a class="link" href="{{ route('admin.orders', ['q' => $order->phone]) }}">{{ __('orders.confirm.history', ['all' => $confirm['all'], 'cancelled' => $confirm['cancelled'], 'returned' => $confirm['returned']]) }}</a>
                @endif
            </p>
            <div class="pactions">
                @if ($confirm['whatsapp'])
                    <a class="btn line" href="{{ $confirm['whatsapp'] }}" target="_blank" rel="noopener">{{ __('orders.confirm.whatsapp') }}</a>
                @endif
                <button class="btn" type="button" wire:click="confirmOrder" data-confirm="{{ __('confirm.order_confirm') }}" wire:loading.attr="disabled">{{ __('orders.confirm.done') }}</button>
                <button class="btn line danger" type="button" wire:click="cancelUnreachable" wire:loading.attr="disabled" data-confirm-danger data-confirm="{{ __('orders.confirm.unreachable_confirm') }}">{{ __('orders.confirm.unreachable') }}</button>
            </div>
        </section>
    @endif

    {{-- The order, delivery and payment (part 9). --}}
    <section class="pbox">
        <h2>{{ __('panel.orders.delivery') }}</h2>
        @if ($editing)
            <form wire:submit="saveDetails" novalidate>
                <div class="pgrid">
                    @foreach (\App\Livewire\Admin\OrderShow::DETAILS as $field)
                        <div>
                            <label for="d-{{ $field }}">{{ __('admin.orders.fields.'.$field) }}</label>
                            <input class="input" id="d-{{ $field }}" type="{{ $field === 'phone' ? 'tel' : 'text' }}" @if ($field === 'phone') dir="ltr" @endif wire:model="details.{{ $field }}" aria-describedby="e-{{ $field }}" @error('details.'.$field) aria-invalid="true" @enderror>
                            <span class="error" id="e-{{ $field }}">@error('details.'.$field){{ $message }}@enderror</span>
                        </div>
                    @endforeach
                </div>
                <div class="pactions">
                    <button class="btn" type="submit" data-confirm="{{ __('confirm.save') }}" wire:loading.attr="disabled">{{ __('admin.save') }}</button>
                    <button class="btn line" type="button" wire:click="closeEdit">{{ __('admin.cancel') }}</button>
                </div>
            </form>
        @else
            <dl class="pdl">
                <div><dt>{{ __('admin.date') }}</dt><dd class="num">{{ $order->created_at->display()->format('Y-m-d H:i') }}</dd></div>
                <div><dt>{{ __('panel.orders.payment') }}</dt><dd>{{ $order->payment_method->label() }}</dd></div>
                <div><dt>{{ __('admin.orders.fields.name') }}</dt><dd>{{ $order->name }}</dd></div>
                <div><dt>{{ __('admin.orders.fields.phone') }}</dt><dd><bdi class="num">{{ $order->phone }}</bdi></dd></div>
                <div class="full"><dt>{{ __('admin.orders.address') }}</dt><dd>{{ $order->address() }}</dd></div>
                @if ($order->note)
                    <div class="full"><dt>{{ __('panel.orders.note') }}</dt><dd class="pre">{{ $order->note }}</dd></div>
                @endif
                <div><dt>{{ __('admin.orders.account') }}</dt><dd>
                    @if ($order->customer)
                        @may('customers')
                            <a class="link" href="{{ route('admin.customers.show', $order->customer) }}"><bdi class="num">{{ $order->customer->phone }}</bdi></a>
                        @else
                            <bdi class="num">{{ $order->customer->phone }}</bdi>
                        @endmay
                    @else
                        {{ __('admin.orders.guest') }}
                    @endif
                </dd></div>
                @if ($order->hasDeposit())
                    {{-- Cancelled from there, where what goes back is worked out (docs/15-pre-launch.md, part 58.9, D-554, D-555). --}}
                    <div><dt>{{ __('special.admin.from_request') }}</dt><dd><a class="link" href="{{ route('admin.requests.show', $order->number) }}">{{ __('special.admin.from_request_link') }}</a></dd></div>
                @else
                {{-- The buyer terms version agreed to (docs/15-pre-launch.md, part 13.4, D-336). --}}
                <div><dt>{{ __('admin.orders.terms') }}</dt><dd>{{ $order->terms_version ? __('admin.orders.terms_version', ['n' => $order->terms_version]) : __('admin.orders.terms_before') }}</dd></div>
                @endif
            </dl>
            <div class="pactions">
                <button class="btn line" type="button" wire:click="edit">{{ __('admin.orders.edit_details') }}</button>
            </div>
        @endif
    </section>

    <section class="pbox">
        <h2>{{ __('admin.orders.totals') }}</h2>
        <dl class="psums">
            <dt>{{ __('panel.orders.subtotal') }}</dt><dd><x-amount :stored="$order->subtotal" /></dd>
            <dt>{{ __('panel.orders.shipping') }}</dt>@if ($order->shipsFree())<dd>{{ __('store.free_shipping.free') }}</dd>@else<dd><x-amount :stored="$order->shipping_total" /></dd>@endif
            <dt>{{ __('panel.orders.tax') }}</dt><dd><x-amount :stored="$order->tax_total" /></dd>
            @if (\App\Support\Amount::milli((string) $order->discount_total) > 0)
                {{-- The store pays the coupon (docs/15-pre-launch.md, part 21.6). --}}
                <dt>{{ __('admin.orders.coupon', ['code' => $order->coupon_code]) }}</dt><dd>−<x-amount :stored="(string) $order->discount_total" /></dd>
            @endif
            <dt><strong>{{ __('admin.orders.total') }}</strong></dt><dd><strong><x-amount :stored="$order->total" /></strong></dd>
            @if ($order->hasDeposit())
                <dt>{{ __('special.paid') }}</dt><dd>−<x-amount :stored="$order->deposit()" /></dd>
                <dt><strong>{{ __('special.admin.due') }}</strong></dt><dd><strong><x-amount :stored="$order->liveTotal()" /></strong></dd>
            @elseif ($order->liveTotal() !== $order->total)
                <dt>{{ __('store.orders.due') }}</dt><dd><x-amount :stored="$order->liveTotal()" /></dd>
            @endif
        </dl>
    </section>

    {{-- Each shipment with its merchant, commission, net and buttons (parts 3 and 9). --}}
    @foreach ($order->merchantOrders as $n => $part)
        <section class="pbox" wire:key="part-{{ $part->id }}">
            <div class="phead">
                <h2>{{ $many ? __('orders.shipment', ['n' => $n + 1]).' — ' : '' }}{{ $part->merchant->trade_name }}</h2>
                <x-order-badge :status="$part->status" />
            </div>
            @if (in_array($part->id, $returnsWaiting, true))
                <p class="note">{{ __('returns.admin.on_order') }} <a class="link" href="{{ route('admin.returns') }}">{{ __('returns.admin.open') }}</a></p>
            @endif
            @include('partials.panel-shipment', ['admin' => true])
            @include('livewire.partials.shipment-actions', ['who' => \App\Orders\Transitions::ADMIN])

        </section>
    @endforeach
</div>
