{{-- The shipments counted in a statement, newest first (docs/07-payments-shipping.md, part 11). --}}
<section class="pbox">
    <h2>{{ __('payments.payouts.lines') }}</h2>
    <div class="ptable">
        <table>
            <thead><tr>
                <th>{{ __('payments.payouts.order') }}</th><th>{{ __('payments.payouts.delivered') }}</th><th>{{ __('payments.payouts.method') }}</th><th>{{ __('payments.payouts.line_amount') }}</th>
            </tr></thead>
            <tbody>
                @forelse ($statement['lines'] as ['part' => $part, 'amount' => $amount])
                    <tr wire:key="line-{{ $part->id }}">
                        <td class="num">{{ $part->order->number }}</td>
                        <td class="num nowrap">{{ $part->delivered_at->display()->format('Y-m-d') }}</td>
                        <td>{{ $part->order->payment_method === \App\Enums\PaymentMethod::Card ? __('payments.payouts.card_net') : __('payments.payouts.cod_commission') }}</td>
                        <td class="nowrap"><x-amount :stored="$amount" /></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">{{ __('admin.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
