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
                <dt>{{ __('special.rest') }}</dt><dd><x-amount :stored="$request->rest()" /></dd>
            </dl>
        @elseif (! $status->priceOpen())
            <p class="muted">—</p>
        @endif
    </section>

    <section class="pbox">
        <h2>{{ __('special.admin.state') }}</h2>
        @if ($asking === 'cancel')
            <form wire:submit="cancelRequest" novalidate>
                @if (in_array($status, \App\Enums\SpecialRequestStatus::HELD, true))
                    <p class="note">{{ __('special.admin.held') }}</p>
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
                @if ($status->next())
                    <button class="btn" type="button" wire:click="move('{{ $status->value }}', '{{ $status->next()->value }}')" data-confirm="{{ __('confirm.request_move', ['status' => $status->next()->label()]) }}" wire:loading.attr="disabled">{{ __('special.admin.to', ['status' => $status->next()->label()]) }}</button>
                @endif
                @if ($status->previous())
                    <button class="btn line" type="button" wire:click="move('{{ $status->value }}', '{{ $status->previous()->value }}')" data-confirm="{{ __('confirm.request_move', ['status' => $status->previous()->label()]) }}" wire:loading.attr="disabled">{{ $status === \App\Enums\SpecialRequestStatus::Cancelled ? __('special.admin.reopen') : __('special.admin.back', ['status' => $status->previous()->label()]) }}</button>
                @endif
                @if ($status->cancellable())
                    <button class="btn line danger" type="button" wire:click="ask('cancel')">{{ __('special.admin.cancel') }}</button>
                @endif
            </div>
        @endif
    </section>
</div>
