<div>
    <p class="crumbs noprint"><a class="link" href="{{ route('merchant.products.show', $variant->product) }}">{{ $variant->product->name }}</a></p>
    <h1 tabindex="-1">{{ __('stock.title') }}</h1>

    @include('partials.stock-card', ['forMerchant' => true, 'export' => route('merchant.stock.export', ['variant' => $variant->id, 'from' => $from, 'to' => $to])])

    @unless ($variant->trashed())
        @include('partials.stock-form', ['action' => 'send', 'title' => __('stock.add.request_title'), 'button' => __('stock.add.send'), 'note' => __('stock.add.request_note')])
    @endunless

    @if ($requests->isNotEmpty())
        <section class="pbox noprint">
            <h2>{{ __('stock.requests.mine') }}</h2>
            <div class="ptable">
                <table>
                    <thead><tr>
                        <th>{{ __('stock.requests.sent_at') }}</th><th>{{ __('stock.requests.request') }}</th><th>{{ __('stock.add.reason') }}</th><th>{{ __('stock.requests.decision') }}</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($requests as $r)
                            <tr wire:key="r-{{ $r->id }}">
                                <td class="num nowrap">{{ $r->created_at->display()->format('Y-m-d H:i') }}</td>
                                <td>{{ __('stock.types.'.$r->type) }} <span class="num">{{ $r->qty }}</span></td>
                                <td>{{ $r->reason }}</td>
                                <td>
                                    <span class="pbadge {{ $r->status }}">{{ __('stock.requests.statuses.'.$r->status) }}</span>
                                    @if ($r->reject_reason)<br><small>{{ $r->reject_reason }}</small>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
