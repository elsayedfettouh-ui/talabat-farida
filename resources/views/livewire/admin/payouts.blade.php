<div>
    <h1 tabindex="-1">{{ __('admin.payouts.title') }}</h1>
    <p class="muted">{{ __('payments.payouts.rule') }}</p>
    <div class="ptable">
        <table>
            <thead><tr>
                <th>{{ __('admin.orders.merchant') }}</th><th>{{ __('admin.payouts.balance') }}</th><th>{{ __('payments.payouts.waiting') }}</th><th>{{ __('admin.payouts.last') }}</th>
            </tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    @php($balance = \App\Support\Amount::milli($row['balance']))
                    <tr wire:key="m-{{ $row['merchant']->id }}">
                        <td><a class="link" href="{{ route('admin.payouts.show', $row['merchant']) }}">{{ $row['merchant']->trade_name }}</a></td>
                        <td class="nowrap">
                            <x-amount :stored="\App\Support\Amount::stored(abs($balance))" />
                            @if ($balance < 0) <small class="muted">{{ __('admin.payouts.on_merchant') }}</small>@endif
                        </td>
                        <td class="nowrap"><x-amount :stored="$row['waiting']" /></td>
                        <td>
                            @if ($row['last'])
                                <span class="num">{{ $row['last']->paid_on->format('Y-m-d') }}</span> — {{ __('admin.payouts.directions.'.$row['last']->direction) }} <x-amount :stored="$row['last']->amount" />
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">{{ __('admin.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
