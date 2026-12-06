<div>
    <h1 tabindex="-1">{{ __('merchant.payouts.title') }}</h1>
    @include('partials.payout-statement', ['merchantView' => true])

    <section class="pbox">
        <h2>{{ __('payments.payouts.movements') }}</h2>
        <div class="ptable">
            <table>
                <thead><tr>
                    <th>{{ __('admin.payouts.paid_on') }}</th><th>{{ __('admin.payouts.direction') }}</th><th>{{ __('admin.payouts.amount') }}</th><th>{{ __('admin.payouts.reference') }}</th><th>{{ __('admin.payouts.note') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($statement['movements'] as $m)
                        <tr wire:key="pay-{{ $m->id }}">
                            <td class="num nowrap">{{ $m->paid_on->format('Y-m-d') }}</td>
                            <td>{{ __('merchant.payouts.directions.'.$m->direction) }}</td>
                            <td class="nowrap"><x-amount :stored="$m->amount" /></td>
                            <td><bdi>{{ $m->reference }}</bdi></td>
                            <td>{{ $m->note }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">{{ __('admin.none') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @include('partials.payout-lines')
</div>
