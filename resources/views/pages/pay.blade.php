{{--
    The card payment page (docs/07-payments-shipping.md, part 3). Card details go into Moyasar's
    own form; the store never sees them. The order stays held until payment_expires_at.
--}}
@extends('layouts.app')

@section('title', __('payments.page.title'))
@section('noindex', true)

@if ($order->awaitingPayment() && $ready)
    @push('head')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/moyasar-payment-form@2.3.1/dist/moyasar.css">
        <script src="https://cdn.jsdelivr.net/npm/moyasar-payment-form@2.3.1/dist/moyasar.umd.min.js" defer></script>
    @endpush
@endif

@section('content')
    <main class="wrap pay" style="padding-block-start:32px">
        <h1 tabindex="-1" style="font-size:clamp(24px,3vw,32px);margin-bottom:16px">{{ __('payments.page.heading', ['number' => $order->number]) }}</h1>

        @if (! $order->awaitingPayment())
            <div class="note" role="alert"><p>{{ __('payments.page.void') }}</p></div>
            <div class="co-acts"><x-button :href="url('/products')">{{ __('payments.page.back_to_shop') }}</x-button></div>
        @else
            @if (session('pay_error'))
                <div class="note bad" role="alert"><p>{{ __('payments.page.failed', ['message' => session('pay_error')]) }}</p></div>
            @endif

            <div class="rev">
                <div>
                    <h3>{{ __('payments.page.total') }}</h3>
                    <strong class="num"><x-amount :stored="$order->total" /></strong>
                </div>
            </div>
            <p class="small">
                {{ __('payments.page.left') }}
                <bdi class="num">{{ $order->payment_expires_at->display()->format('H:i') }}</bdi>.
                <span class="muted">{{ __('payments.page.left_hint') }}</span>
            </p>

            @if ($ready)
                <div class="mysr-form" style="margin-block:20px"></div>
                <p class="small muted">{{ __('payments.page.secure') }}</p>
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        const form = @json($form);
                        form.element = '.mysr-form';
                        // Keep the payment id before the bank's page, so a closed tab loses nothing.
                        form.on_completed = async function (payment) {
                            try {
                                await fetch(@json($saveUrl), {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                                    body: JSON.stringify({ id: payment.id }),
                                    credentials: 'same-origin',
                                });
                            } catch (e) {
                                // The way back from the bank and the webhook still find the payment.
                            }
                        };
                        window.Moyasar.init(form);
                    });
                </script>
            @else
                <div class="note" role="alert"><p>{{ __('payments.page.unavailable') }}</p></div>
            @endif

            @include('partials.order-shipments', ['timeline' => false])
            <div class="sumbox" style="margin-top:20px">
                @include('partials.order-sums')
            </div>
            <livewire:cancel-order :number="$order->number" />
        @endif
    </main>
@endsection
