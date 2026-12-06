@php($many = $order->merchantOrders->count() > 1)
<div>
    <p class="crumbs"><a class="link" href="{{ route('admin.orders') }}">{{ __('admin.orders.title') }}</a></p>
    <div class="phead">
        <h1 tabindex="-1">{{ __('admin.orders.order_no') }} <bdi class="num">{{ $order->number }}</bdi></h1>
        <x-order-badge :status="$order->status()" />
        <a class="btn line" href="{{ route('admin.orders.print', $order->number) }}" target="_blank" rel="noopener">{{ __('panel.orders.print') }}</a>
    </div>

    @error('state') <p class="error" role="alert">{{ $message }}</p> @enderror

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
                    <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('admin.save') }}</button>
                    <button class="btn line" type="button" wire:click="closeEdit">{{ __('admin.cancel') }}</button>
                </div>
            </form>
        @else
            <dl class="pdl">
                <div><dt>{{ __('admin.date') }}</dt><dd class="num">{{ $order->created_at->display()->format('Y-m-d H:i') }}</dd></div>
                <div><dt>{{ __('panel.orders.payment') }}</dt><dd>{{ $order->payment_method->label() }} — {{ $order->payment_status->label() }}</dd></div>
                <div><dt>{{ __('admin.orders.fields.name') }}</dt><dd>{{ $order->name }}</dd></div>
                <div><dt>{{ __('admin.orders.fields.phone') }}</dt><dd><bdi class="num">{{ $order->phone }}</bdi></dd></div>
                <div class="full"><dt>{{ __('admin.orders.address') }}</dt><dd>{{ $order->address() }}</dd></div>
                @if ($order->note)
                    <div class="full"><dt>{{ __('panel.orders.note') }}</dt><dd class="pre">{{ $order->note }}</dd></div>
                @endif
                <div><dt>{{ __('admin.orders.account') }}</dt><dd>
                    @if ($order->customer)
                        <a class="link" href="{{ route('admin.customers.show', $order->customer) }}"><bdi class="num">{{ $order->customer->phone }}</bdi></a>
                    @else
                        {{ __('admin.orders.guest') }}
                    @endif
                </dd></div>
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
            <dt>{{ __('panel.orders.shipping') }}</dt><dd><x-amount :stored="$order->shipping_total" /></dd>
            <dt>{{ __('panel.orders.tax') }}</dt><dd><x-amount :stored="$order->tax_total" /></dd>
            <dt><strong>{{ __('admin.orders.total') }}</strong></dt><dd><strong><x-amount :stored="$order->total" /></strong></dd>
            @if ($order->liveTotal() !== $order->total)
                <dt>{{ __('store.orders.due') }}</dt><dd><x-amount :stored="$order->liveTotal()" /></dd>
            @endif
        </dl>
    </section>

    {{-- Card payments and refunds (docs/07-payments-shipping.md, part 13). --}}
    @if ($order->payment_method === \App\Enums\PaymentMethod::Card)
        <section class="pbox">
            <h2>{{ __('admin.orders.payment_box') }}</h2>
            <dl class="pdl">
                <div><dt>{{ __('admin.orders.payment_state') }}</dt><dd>{{ $order->payment_status->label() }}</dd></div>
                @if ($order->paid_at)
                    <div><dt>{{ __('admin.orders.paid_at') }}</dt><dd class="num">{{ $order->paid_at->display()->format('Y-m-d H:i') }}</dd></div>
                @endif
                @if ($order->payment_expires_at && $order->payment_status === \App\Enums\PaymentStatus::Pending)
                    <div><dt>{{ __('admin.orders.expires_at') }}</dt><dd class="num">{{ $order->payment_expires_at->display()->format('Y-m-d H:i') }}</dd></div>
                @endif
            </dl>
            @if ($order->payments->isNotEmpty())
                <div class="ptable">
                    <table>
                        <thead><tr>
                            <th>{{ __('admin.orders.payment_id') }}</th><th>{{ __('admin.orders.card') }}</th><th>{{ __('admin.orders.amount') }}</th><th>{{ __('admin.orders.gateway_status') }}</th><th>{{ __('admin.orders.bank_message') }}</th>
                        </tr></thead>
                        <tbody>
                            @foreach ($order->payments as $payment)
                                <tr wire:key="pay-{{ $payment->id }}">
                                    <td><bdi class="num small">{{ $payment->gateway_id }}</bdi></td>
                                    <td>{{ $payment->card_brand ?? $payment->method }}@if ($payment->card_last4) <bdi class="num">•••• {{ $payment->card_last4 }}</bdi>@endif</td>
                                    <td class="nowrap"><x-amount :stored="$payment->amount" /></td>
                                    <td>{{ $payment->status }}</td>
                                    <td>{{ $payment->message }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @php($refunds = $order->payments->flatMap->refunds)
            @if ($refunds->isNotEmpty())
                <h3>{{ __('admin.orders.refunds') }}</h3>
                <div class="ptable">
                    <table>
                        <thead><tr>
                            <th>{{ __('admin.date') }}</th><th>{{ __('admin.orders.amount') }}</th><th>{{ __('admin.orders.refund_for') }}</th><th>{{ __('admin.orders.refund_by') }}</th><th>{{ __('admin.orders.refund_state') }}</th><th></th>
                        </tr></thead>
                        <tbody>
                            @foreach ($refunds as $refund)
                                <tr wire:key="refund-{{ $refund->id }}">
                                    <td class="num">{{ $refund->created_at->display()->format('Y-m-d H:i') }}</td>
                                    <td class="nowrap"><x-amount :stored="$refund->amount" /></td>
                                    <td>{{ $refund->merchantOrder?->merchant->trade_name ?? __('admin.orders.whole_payment') }}@if ($refund->reason) <span class="muted">— {{ $refund->reason }}</span>@endif</td>
                                    <td>{{ $refund->admin?->name ?? __('admin.orders.automatic') }}</td>
                                    <td>{{ __('admin.orders.refund_states.'.$refund->status) }}@if ($refund->error) <span class="muted small">— {{ $refund->error }}</span>@endif</td>
                                    <td>
                                        @if ($refund->status === \App\Models\Refund::FAILED)
                                            <button type="button" class="btn line" wire:click="retryRefund({{ $refund->id }})" wire:loading.attr="disabled">{{ __('admin.orders.retry') }}</button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    {{-- Each shipment with its merchant, commission, net and buttons (parts 3 and 9). --}}
    @foreach ($order->merchantOrders as $n => $part)
        <section class="pbox" wire:key="part-{{ $part->id }}">
            <div class="phead">
                <h2>{{ $many ? __('orders.shipment', ['n' => $n + 1]).' — ' : '' }}{{ $part->merchant->trade_name }}</h2>
                <x-order-badge :status="$part->status" />
            </div>
            @include('partials.panel-shipment', ['admin' => true])
            @include('livewire.partials.shipment-actions', ['who' => \App\Orders\Transitions::ADMIN])

            {{-- A returned shipment of a paid order: refund with an amount (D-143). --}}
            @if ($part->status === \App\Enums\MerchantOrderStatus::Returned && $order->payment_status->isPaid() && \App\Support\Amount::milli(\App\Payments\Refunder::leftOfPart($part)) > 0)
                @if ($refundPart === $part->id)
                    <form class="pbox preasonbox" wire:submit="confirmRefund" novalidate>
                        <h3>{{ __('admin.orders.refund') }}</h3>
                        <div class="pgrid">
                            <div>
                                <label for="refund-amount">{{ __('admin.orders.refund_amount') }}</label>
                                <input class="input" id="refund-amount" type="text" inputmode="decimal" dir="ltr" wire:model="refundAmount" aria-describedby="e-refund-amount" @error('refundAmount') aria-invalid="true" @enderror autofocus>
                                <span class="error" id="e-refund-amount">@error('refundAmount'){{ $message }}@enderror</span>
                            </div>
                            <div>
                                <label for="refund-reason">{{ __('admin.orders.refund_reason') }} <span class="muted">{{ __('payments.tracking.optional') }}</span></label>
                                <input class="input" id="refund-reason" type="text" maxlength="255" wire:model="refundReason" aria-describedby="e-refund-reason">
                                <span class="error" id="e-refund-reason">@error('refundReason'){{ $message }}@enderror</span>
                            </div>
                        </div>
                        <div class="pactions">
                            <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('admin.orders.refund') }}</button>
                            <button class="btn line" type="button" wire:click="closeRefund">{{ __('orders.keep') }}</button>
                        </div>
                    </form>
                @else
                    <div class="pactions">
                        <button type="button" class="btn" wire:click="askRefund({{ $part->id }})">{{ __('admin.orders.refund') }}</button>
                    </div>
                @endif
            @endif
        </section>
    @endforeach
</div>
