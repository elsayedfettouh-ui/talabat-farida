<div>
    <p class="crumbs"><a class="link" href="{{ route('admin.payouts') }}">{{ __('admin.payouts.title') }}</a></p>
    <div class="phead">
        <h1 tabindex="-1">{{ $merchant->trade_name }}</h1>
        @unless ($adding)
            <button class="btn" type="button" wire:click="add">{{ __('admin.payouts.add') }}</button>
        @endunless
    </div>

    @include('partials.payout-statement', ['merchantView' => false, 'title' => __('payments.payouts.statement').': '.$merchant->trade_name, 'export' => route('admin.payouts.export', ['merchant' => $merchant->id, 'from' => $from, 'to' => $to])])

    @if ($adding)
        <form class="pbox" wire:submit="save" novalidate>
            <h2>{{ __('admin.payouts.add') }}</h2>
            <fieldset class="opts">
                <legend>{{ __('admin.payouts.direction') }}</legend>
                @foreach (\App\Models\MerchantPayout::DIRECTIONS as $dir)
                    <label class="opt"><input type="radio" name="direction" value="{{ $dir }}" wire:model.live="direction"> <span>{{ __('admin.payouts.directions.'.$dir) }}</span></label>
                @endforeach
            </fieldset>
            @php($adjustment = \App\Models\MerchantPayout::isAdjustment($direction))
            @if ($adjustment)
                <p class="muted">{{ __('admin.payouts.adjust_hint') }}</p>
            @endif
            <div class="pgrid">
                <div>
                    <label for="p-amount">{{ __('admin.payouts.amount') }}</label>
                    <input class="input" id="p-amount" type="text" inputmode="decimal" dir="ltr" wire:model="amount" aria-describedby="e-amount" @error('amount') aria-invalid="true" @enderror>
                    <span class="error" id="e-amount">@error('amount'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="p-date">{{ __('admin.payouts.paid_on') }}</label>
                    <input class="input" id="p-date" type="date" wire:model="paid_on" aria-describedby="e-date" @error('paid_on') aria-invalid="true" @enderror>
                    <span class="error" id="e-date">@error('paid_on'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="p-ref">{{ __('admin.payouts.reference') }} <span class="muted">{{ __('admin.optional') }}</span></label>
                    <input class="input" id="p-ref" type="text" maxlength="100" wire:model="reference" aria-describedby="e-ref">
                    <span class="error" id="e-ref">@error('reference'){{ $message }}@enderror</span>
                </div>
                <div>
                    @if ($adjustment)
                        <label for="p-note">{{ __('admin.payouts.reason') }}</label>
                    @else
                        <label for="p-note">{{ __('admin.payouts.note') }} <span class="muted">{{ __('admin.optional') }}</span></label>
                    @endif
                    <input class="input" id="p-note" type="text" maxlength="255" wire:model="note" aria-describedby="e-note" @if ($adjustment) required @endif @error('note') aria-invalid="true" @enderror>
                    <span class="error" id="e-note">@error('note'){{ $message }}@enderror</span>
                </div>
            </div>
            <div class="pactions">
                <button class="btn" type="submit" data-confirm="{{ __('confirm.payout_add') }}" wire:loading.attr="disabled">{{ __('admin.save') }}</button>
                <button class="btn line" type="button" wire:click="closeAdd">{{ __('admin.cancel') }}</button>
            </div>
        </form>
    @endif

    <section class="pbox noprint">
        <h2>{{ __('payments.payouts.movements') }}</h2>
        <div class="ptable">
            <table>
                <thead><tr>
                    <th>{{ __('admin.payouts.paid_on') }}</th><th>{{ __('admin.payouts.direction') }}</th><th>{{ __('admin.payouts.amount') }}</th><th>{{ __('admin.payouts.reference') }}</th><th>{{ __('admin.payouts.note') }}</th><th>{{ __('admin.payouts.by') }}</th><th></th>
                </tr></thead>
                <tbody>
                    @forelse ($total['movements'] as $m)
                        <tr wire:key="pay-{{ $m->id }}">
                            <td class="num nowrap">{{ $m->paid_on->format('Y-m-d') }}</td>
                            <td>{{ __('admin.payouts.directions.'.$m->direction) }}</td>
                            <td class="nowrap"><x-amount :stored="$m->amount" /></td>
                            <td><bdi>{{ $m->reference }}</bdi></td>
                            <td>{{ $m->note }}</td>
                            <td>{{ $m->admin?->name }}</td>
                            <td><button type="button" class="link danger" wire:click="delete({{ $m->id }})" data-confirm-danger data-confirm-yes="{{ __('confirm.delete') }}" data-confirm="{{ __('admin.payouts.delete_confirm') }}">{{ __('admin.payouts.delete') }}</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted">{{ __('admin.none') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>
