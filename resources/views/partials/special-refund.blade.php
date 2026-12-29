{{-- What goes back to the buyer of a cancelled special request, under its reason (docs/15-pre-launch.md, part 58.9, D-554). $request --}}
@if ($request->refund_due !== null)
    @php($money = fn (string $stored) => \App\Support\Money::fromStored($stored).' '.\App\Support\Currency::symbol())
    <p class="note" style="margin-block-start:8px">{{ \App\Support\Amount::milli($request->refund_fee) > 0
        ? __('special.refund_part', ['fee' => $money($request->refund_fee), 'percent' => $request->refund_percent, 'refund' => $money($request->refund_due)])
        : __('special.refund_all', ['refund' => $money($request->refund_due)]) }}@if ($request->refunded_at) {{ __('special.refunded', ['date' => $request->refunded_at->display()->format('Y/m/d')]) }}@endif</p>
@endif
