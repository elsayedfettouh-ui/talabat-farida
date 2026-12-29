{{-- One special request (docs/15-pre-launch.md, part 58, D-547, D-548). --}}
@php($status = $request->status)
<div>
    <x-panel-back :href="route('admin.requests')" :to="__('special.admin.title')" />
    <div class="phead">
        <h1 tabindex="-1">{{ __('special.number') }} <bdi class="num">{{ $request->number }}</bdi></h1>
        <span class="pbadge o-{{ $status->colour() }}">{{ $status->label() }}</span>
    </div>

    @error('state') <p class="error" role="alert">{{ $message }}</p> @enderror

    <section class="pbox">
        <h2>{{ __('special.admin.request') }}</h2>
        <dl class="pdl">
            <div class="full"><dt>{{ __('special.admin.item') }}</dt><dd style="white-space:pre-line;overflow-wrap:anywhere" dir="auto">{{ $request->item }}</dd></div>
            @if ($request->variant?->product && ! $request->variant->product->trashed())
                <div class="full"><dt>{{ __('special.admin.product') }}</dt><dd><a class="link" href="{{ \App\Stock\StockAlerts::url($request->variant) }}" target="_blank" rel="noopener">{{ $request->variant->product->name }}</a> <span class="num">× {{ $request->qty }}</span> <span class="muted small">{{ __('special.admin.product_note') }}</span></dd></div>
            @endif
            @if ($request->photo)
                <div class="full"><dt>{{ __('special.admin.photo') }}</dt><dd><a href="{{ route('admin.requests.photo', $request->number) }}" target="_blank" rel="noopener" aria-label="{{ __('special.admin.photo_open') }}"><img src="{{ route('admin.requests.photo', $request->number) }}" alt="" loading="lazy" style="display:block;max-width:240px;max-height:240px;border-radius:8px"></a></dd></div>
            @endif
            <div><dt>{{ __('special.admin.budget') }}</dt><dd>@if ($request->budget !== null)<x-amount :stored="$request->budget" />@else—@endif</dd></div>
            <div><dt>{{ __('admin.date') }}</dt><dd class="num">{{ $request->created_at->display()->format('Y-m-d H:i') }}</dd></div>
            <div><dt>{{ __('special.admin.buyer') }}</dt><dd>{{ $request->name }}</dd></div>
            <div><dt>{{ __('special.admin.phone') }}</dt><dd><bdi class="num">{{ $request->phone }}</bdi></dd></div>
            <div><dt>{{ __('special.admin.city') }}</dt><dd>{{ $request->city }}</dd></div>
            @if ($request->cancel_reason)
                <div class="full"><dt>{{ __('special.admin.cancel_reason') }}</dt><dd>{{ $request->cancel_reason }}</dd></div>
            @endif
        </dl>
        @if ($whatsapp)
            <div class="pactions">
                <a class="btn" href="{{ $whatsapp }}" target="_blank" rel="noopener">{{ __('special.admin.contact') }}</a>
            </div>
            <small class="muted">{{ __('special.admin.contact_hint') }}</small>
        @endif
    </section>

    <section class="pbox">
        <h2>{{ __('special.admin.offer') }}</h2>
        @if ($status->priceOpen())
            <form wire:submit="savePrice" novalidate>
                <label for="sr-price">{{ __('special.admin.price') }}</label>
                <div style="display:flex;gap:8px;max-width:420px">
                    <input class="input num" id="sr-price" inputmode="decimal" dir="ltr" maxlength="15" wire:model="price" style="flex:1;min-width:0" aria-describedby="h-price e-price" @error('price') aria-invalid="true" @enderror>
                    <button class="btn" type="submit" style="flex:none;width:auto" wire:loading.attr="disabled">{{ __('admin.save') }}</button>
                </div>
                <small class="muted" id="h-price">{{ __('special.admin.price_hint', ['percent' => $percent]) }}</small>
                <span class="error" id="e-price">@error('price'){{ $message }}@enderror</span>
            </form>
        @endif
        @if ($request->price !== null)
            <dl class="psums" style="margin-block-start:12px">
                <dt>{{ __('special.price') }}</dt><dd><x-amount :stored="$request->price" /></dd>
                <dt>{{ __('special.product.delivery') }}</dt><dd>{{ __($request->free_delivery ? 'store.free_shipping.free' : 'special.admin.delivery_added') }}</dd>
                <dt>{{ __('special.deposit', ['percent' => $request->deposit_percent]) }}</dt><dd><x-amount :stored="$request->deposit" /></dd>
                @if ($request->deposit_paid !== null)
                    <dt>{{ __('special.paid') }} <span class="small">({{ $request->deposit_method?->label() }}، <bdi class="num">{{ $request->paidOn() }}</bdi>)</span></dt><dd><x-amount :stored="$request->deposit_paid" /></dd>
                @endif
                @if ($status !== \App\Enums\SpecialRequestStatus::Cancelled)
                    <dt>{{ __('special.rest') }}</dt><dd><x-amount :stored="$request->rest()" /></dd>
                @endif
            </dl>
        @elseif (! $status->priceOpen())
            <p class="muted">—</p>
        @endif
        @if ($request->refund_due !== null)
            {{-- What goes back after a cancel (part 58.9, D-554). --}}
            <dl class="psums" style="margin-block-start:16px">
                @if (\App\Support\Amount::milli($request->refund_fee) > 0)
                    <dt>{{ __('special.admin.refund_fee', ['percent' => $request->refund_percent]) }}</dt><dd><x-amount :stored="$request->refund_fee" /></dd>
                @endif
                <dt>{{ __('special.admin.refund') }}</dt><dd><x-amount :stored="$request->refund_due" /></dd>
            </dl>
            @if ($request->refundWaits())
                <div class="pactions"><button class="btn" type="button" wire:click="refunded" data-confirm="{{ __('special.admin.refund_confirm', ['refund' => \App\Support\Money::fromStored($request->refund_due).' '.\App\Support\Currency::symbol()]) }}" wire:loading.attr="disabled">{{ __('special.admin.refund_done') }}</button></div>
            @elseif ($request->refunded_at)
                <p class="muted">{{ __('special.admin.refund_on', ['date' => $request->refunded_at->display()->format('Y-m-d H:i')]) }}</p>
            @endif
        @endif
    </section>

    {{-- It arrived: the address, and it becomes an order to ship (part 58.9, D-555). --}}
    @if ($converting && $asking === null)
        <section class="pbox">
            <h2>{{ __('special.admin.convert') }}</h2>
            <p class="muted">{{ __('special.admin.convert_hint') }}</p>
            <form wire:submit="convert" novalidate>
                <div class="pgrid">
                    @foreach (['area' => 100, 'address' => 120] as $field => $max)
                        <div>
                            <label for="c-{{ $field }}">{{ __('admin.orders.fields.'.$field) }}</label>
                            <input class="input" id="c-{{ $field }}" type="text" maxlength="{{ $max }}" wire:model="{{ $field }}" required aria-describedby="e-c-{{ $field }}" @error($field) aria-invalid="true" @enderror>
                            <span class="error" id="e-c-{{ $field }}">@error($field){{ $message }}@enderror</span>
                        </div>
                    @endforeach
                    <div>
                        <label for="c-note">{{ __('panel.orders.note') }} <span class="muted">{{ __('special.optional') }}</span></label>
                        <input class="input" id="c-note" type="text" maxlength="300" wire:model="note" aria-describedby="e-c-note" @error('note') aria-invalid="true" @enderror>
                        <span class="error" id="e-c-note">@error('note'){{ $message }}@enderror</span>
                    </div>
                    @unless ($request->variant?->product)
                        <div>
                            <label for="c-weight">{{ __('special.admin.weight') }} <span class="muted">{{ __('special.optional') }}</span></label>
                            <input class="input" id="c-weight" type="text" inputmode="decimal" dir="ltr" maxlength="8" wire:model.live.debounce.500ms="weight" aria-describedby="h-c-weight e-c-weight" @error('weight') aria-invalid="true" @enderror>
                            <small class="muted" id="h-c-weight">{{ __('special.admin.weight_hint', ['kg' => \App\Orders\ShippingRates::baseKg()]) }}</small>
                            <span class="error" id="e-c-weight">@error('weight'){{ $message }}@enderror</span>
                        </div>
                    @endunless
                </div>
                @if ($sums)
                    @php($show = fn (int $minor) => \App\Support\Amount::stored(\App\Support\Amount::fromMinor($minor)))
                    <dl class="psums">
                        <dt>{{ __('special.price') }}</dt><dd><x-amount :stored="$show($sums['price'])" /></dd>
                        <dt>{{ __('special.product.delivery') }} — {{ $request->city }}</dt><dd>@if ($sums['waived'] > 0){{ __('store.free_shipping.free') }}@else<x-amount :stored="$show($sums['fee'] + $sums['fee_tax'])" />@endif</dd>
                        <dt>{{ __('special.paid') }}</dt><dd>−<x-amount :stored="$show($sums['deposit'])" /></dd>
                        <dt>{{ __('special.admin.due') }}</dt><dd><x-amount :stored="$show($sums['due'])" /></dd>
                    </dl>
                    <div class="pactions"><button class="btn" type="submit" data-confirm="{{ __('special.admin.convert_confirm') }}" wire:loading.attr="disabled">{{ __('special.admin.convert_button') }}</button></div>
                @else
                    <p class="error" role="alert">{{ __('special.admin.no_delivery', ['city' => $request->city]) }}</p>
                @endif
            </form>
        </section>
    @endif

    <section class="pbox">
        <h2>{{ __('special.admin.state') }}</h2>
        @if ($asking === 'cancel')
            <form wire:submit="cancelRequest" novalidate>
                @if (in_array($status, \App\Enums\SpecialRequestStatus::HELD, true))
                    <p class="note">{{ __('special.admin.held') }}</p>
                    <fieldset class="opts" style="grid-template-columns:1fr">
                        <legend>{{ __('special.admin.why') }}</legend>
                        @foreach ($refunds as $key => $back)
                            @php($money = fn (string $stored) => \App\Support\Money::fromStored($stored).' '.\App\Support\Currency::symbol())
                            <label class="opt"><input type="radio" name="why" value="{{ $key }}" wire:model="why"> <span><strong>{{ __('special.admin.whys.'.$key) }}</strong><span class="small">{{ $back['refund_percent'] > 0
                                ? __('special.admin.refund_less', ['fee' => $money($back['refund_fee']), 'percent' => $back['refund_percent'], 'refund' => $money($back['refund_due'])])
                                : __('special.admin.refund_full', ['refund' => $money($back['refund_due'])]) }}</span></span></label>
                        @endforeach
                        <span class="error" role="alert">@error('why'){{ $message }}@enderror</span>
                    </fieldset>
                    @if ($status === \App\Enums\SpecialRequestStatus::Arrived)
                        <p class="small muted">{{ __('special.admin.no_stock') }}</p>
                    @endif
                @endif
                <label for="reason">{{ __('special.admin.cancel_reason') }}</label>
                <textarea class="input" id="reason" rows="3" maxlength="500" wire:model="reason" aria-describedby="h-reason e-reason" @error('reason') aria-invalid="true" @enderror autofocus></textarea>
                <small class="muted" id="h-reason">{{ __('special.admin.cancel_hint') }}</small>
                <span class="error" id="e-reason">@error('reason'){{ $message }}@enderror</span>
                <div class="pactions">
                    <button class="btn danger" type="submit" data-confirm-danger data-confirm="{{ __('confirm.with_reason', ['action' => __('special.admin.cancel')]) }}" data-confirm-yes="{{ __('special.admin.cancel') }}" wire:loading.attr="disabled">{{ __('special.admin.cancel') }}</button>
                    <button class="btn line" type="button" wire:click="cancel">{{ __('admin.back') }}</button>
                </div>
            </form>
        @elseif ($asking === 'deposit')
            {{-- The deposit as it was paid (part 58.9, D-553). --}}
            <form wire:submit="saveDeposit" novalidate>
                <div class="pgrid">
                    <div>
                        <label for="p-paid">{{ __('special.admin.paid') }}</label>
                        <input class="input" id="p-paid" type="text" inputmode="decimal" dir="ltr" maxlength="15" wire:model="paid" aria-describedby="h-paid e-paid" @error('paid') aria-invalid="true" @enderror autofocus>
                        <small class="muted" id="h-paid">{{ __('special.admin.paid_hint', ['deposit' => \App\Support\Money::fromStored((string) $request->deposit).' '.\App\Support\Currency::symbol()]) }}</small>
                        <span class="error" id="e-paid">@error('paid'){{ $message }}@enderror</span>
                    </div>
                    <div>
                        <label for="p-on">{{ __('special.admin.paid_on') }}</label>
                        <input class="input" id="p-on" type="date" min="{{ $request->created_at->display()->toDateString() }}" max="{{ now()->display()->toDateString() }}" wire:model="paid_on" aria-describedby="h-on e-on" @error('paid_on') aria-invalid="true" @enderror>
                        <small class="muted" id="h-on">{{ __('special.admin.paid_on_hint') }}</small>
                        <span class="error" id="e-on">@error('paid_on'){{ $message }}@enderror</span>
                    </div>
                    <div>
                        <label for="p-method">{{ __('special.admin.method') }}</label>
                        <select class="input" id="p-method" wire:model="method" aria-describedby="e-method" @error('method') aria-invalid="true" @enderror>
                            <option value="">—</option>
                            @foreach (\App\Enums\DepositMethod::cases() as $m)
                                <option value="{{ $m->value }}">{{ $m->label() }}</option>
                            @endforeach
                        </select>
                        <span class="error" id="e-method">@error('method'){{ $message }}@enderror</span>
                    </div>
                </div>
                <div class="pactions">
                    <button class="btn" type="submit" data-confirm="{{ __('confirm.request_move', ['status' => \App\Enums\SpecialRequestStatus::Deposit->label()]) }}" wire:loading.attr="disabled">{{ __('special.admin.deposit_save') }}</button>
                    <button class="btn line" type="button" wire:click="cancel">{{ __('admin.back') }}</button>
                </div>
            </form>
        @else
            <ul>
                @foreach (\App\Enums\SpecialRequestStatus::cases() as $s)
                    @php($at = $s === $status || ($s->step() !== null && $s->step() < ($status->step() ?? PHP_INT_MAX)) ? $request->reachedAt($s) : null)
                    @if ($at)
                        <li><span class="num muted">{{ $at->display()->format('Y-m-d H:i') }}</span> {{ $s->label() }}</li>
                    @endif
                @endforeach
            </ul>
            <div class="pactions">
                @if ($request->order_id !== null)
                    {{-- From here its state follows the order (D-555). --}}
                    <a class="btn" href="{{ route('admin.orders.show', $request->number) }}">{{ __('special.admin.order_link', ['number' => $request->number]) }}</a>
                @elseif ($status === \App\Enums\SpecialRequestStatus::Contacted && $request->price !== null)
                    <button class="btn" type="button" wire:click="askDeposit">{{ __('special.admin.deposit_save') }}</button>
                @elseif ($status->next() && $status !== \App\Enums\SpecialRequestStatus::Arrived)
                    <button class="btn" type="button" wire:click="move('{{ $status->value }}', '{{ $status->next()->value }}')" data-confirm="{{ __('confirm.request_move', ['status' => $status->next()->label()]) }}" wire:loading.attr="disabled">{{ __('special.admin.to', ['status' => $status->next()->label()]) }}</button>
                @endif
                @if ($status->previous() && $request->order_id === null && ! ($status === \App\Enums\SpecialRequestStatus::Cancelled && $request->deposit_paid !== null))
                    <button class="btn line" type="button" wire:click="move('{{ $status->value }}', '{{ $status->previous()->value }}')" data-confirm="{{ __('confirm.request_move', ['status' => $status->previous()->label()]) }}@if ($status === \App\Enums\SpecialRequestStatus::Deposit) {{ __('special.admin.back_deposit') }}@endif" wire:loading.attr="disabled">{{ $status === \App\Enums\SpecialRequestStatus::Cancelled ? __('special.admin.reopen') : __('special.admin.back', ['status' => $status->previous()->label()]) }}</button>
                @endif
                @if ($status->cancellable())
                    <button class="btn line danger" type="button" wire:click="ask('cancel')">{{ __('special.admin.cancel') }}</button>
                @endif
            </div>
        @endif
    </section>
</div>
