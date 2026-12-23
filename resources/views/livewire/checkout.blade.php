<div>
    <ol class="steps">
        @foreach (__('store.checkout.steps') as $i => $label)
            <li @class(['on' => $i + 1 <= $step]) @if ($i + 1 === $step) aria-current="step" @endif><bdi class="num">{{ $i + 1 }}</bdi>. {{ $label }}</li>
        @endforeach
    </ol>

    @php($messages = array_values(array_unique(array_merge($notices, $review->notices))))
    @if ($messages)
        <div class="note" role="status" style="margin-block-end:16px">
            @foreach ($messages as $message)
                <p>{{ $message }}</p>
            @endforeach
            @if ($notices)
                <p>{{ __('store.checkout.check_again') }}</p>
            @endif
        </div>
    @endif

    <div class="co">
        <div>
            @if ($step === 1)
                <form id="coform" wire:submit="next" novalidate>
                    <h2 tabindex="-1">{{ __('store.checkout.details') }}</h2>
                    <p class="small muted">{{ __('store.checkout.areas') }}</p>
                    <div class="fields">
                        @foreach (\App\Livewire\Checkout::FIELDS as $field)
                            @continue($field === 'email' && ! $guest)
                            @php($attrs = __('store.checkout.fields.'.$field))
                            <div @class(['full' => in_array($field, ['address', 'note'])])>
                                <label for="c-{{ $field }}">{{ $attrs['label'] }}</label>
                                @if ($field === 'note')
                                    <textarea class="input" id="c-note" wire:model="note" maxlength="300" aria-describedby="e-note" @error('note') aria-invalid="true" @enderror></textarea>
                                @elseif ($field === 'city')
                                    {{-- Open governorates only, with their shipping price (docs/14-egypt.md, part 5). --}}
                                    <select class="input" id="c-city" wire:model.live="city" required aria-describedby="e-city" @error('city') aria-invalid="true" @enderror>
                                        <option value="">{{ __('store.checkout.choose_governorate') }}</option>
                                        @foreach ($governorates as $g)
                                            <option value="{{ $g->name }}">{{ $g->name }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input class="input" id="c-{{ $field }}" wire:model="{{ $field }}" maxlength="{{ $field === 'address' ? 120 : 100 }}" required
                                        autocomplete="{{ $attrs['autocomplete'] }}"
                                        @if ($field === 'phone') type="tel" inputmode="tel" dir="ltr" style="text-align:right" @endif
                                        @if ($field === 'email') type="email" inputmode="email" dir="ltr" style="text-align:right" @endif
                                        aria-describedby="e-{{ $field }}" @error($field) aria-invalid="true" @enderror>
                                @endif
                                {{-- Said as soon as the governorate is chosen, and again as the error of the "next" button (docs/14-egypt.md, part 5.1). --}}
                                <span class="error" id="e-{{ $field }}" @if ($field === 'city') role="alert" @endif>@if ($field === 'city' && $review->undeliveredMessage()){{ $review->undeliveredMessage() }}@else @error($field){{ $message }}@enderror @endif</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="co-acts">
                        <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('store.checkout.to_payment') }}</button>
                        <a class="btn line" href="{{ url('/cart') }}">{{ __('store.checkout.back_to_cart') }}</a>
                    </div>
                </form>
            @elseif ($step === 2)
                <form id="coform" wire:submit="next">
                    <fieldset class="opts">
                        <legend tabindex="-1">{{ __('store.checkout.payment') }}</legend>
                        {{-- Cash on delivery at launch (D-217). --}}
                        @foreach (\App\Enums\PaymentMethod::cases() as $method)
                            @continue(! $method->enabled())
                            <label class="opt">
                                <input type="radio" name="pay" value="{{ $method->value }}" wire:model="pay">
                                <span><strong>{{ $method->label() }}</strong>
                                    <small>{{ __('store.pay.'.$method->value.'.text') }}</small></span>
                            </label>
                        @endforeach
                    </fieldset>
                    @error('pay')<p class="error">{{ $message }}</p>@enderror
                    <div class="co-acts">
                        <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('store.checkout.to_review') }}</button>
                        <button class="btn line" type="button" wire:click="back">{{ __('store.checkout.back') }}</button>
                    </div>
                </form>
            @else
                <form id="coform" wire:submit="confirm">
                    <h2 tabindex="-1">{{ __('store.checkout.review') }}</h2>
                    <div class="rev">
                        <div>
                            <h3>{{ __('store.checkout.delivery') }}</h3>
                            {{ $name }}<br><bdi>{{ $phone }}</bdi><br><bdi>{{ $email }}</bdi><br>{{ implode('، ', [$city, $area, $address]) }}
                            @if ($note !== '')<br>{{ $note }}@endif
                        </div>
                        <button type="button" wire:click="goTo(1)" aria-label="{{ __('store.checkout.edit_delivery') }}">{{ __('store.checkout.edit') }}</button>
                    </div>
                    <div class="rev">
                        <div><h3>{{ __('store.checkout.payment') }}</h3>{{ __('store.pay.'.$pay.'.name') }}</div>
                        <button type="button" wire:click="goTo(2)" aria-label="{{ __('store.checkout.edit_payment') }}">{{ __('store.checkout.edit') }}</button>
                    </div>
                    {{-- A discount code (docs/15-pre-launch.md, part 21.5): Enter applies it instead of confirming the order. --}}
                    <div class="coupon">
                        <label for="c-coupon">{{ __('store.coupon.label') }}</label>
                        @if ($coupon)
                            <p class="coupon-on"><bdi dir="ltr">{{ $coupon }}</bdi> <button class="link" type="button" wire:click="removeCoupon">{{ __('store.coupon.remove') }}</button></p>
                        @else
                            <div class="coupon-row">
                                <input class="input" id="c-coupon" wire:model="couponInput" maxlength="30" dir="ltr" autocomplete="off" autocapitalize="characters" spellcheck="false"
                                    wire:keydown.enter.prevent="applyCoupon" aria-describedby="e-coupon" @error('coupon') aria-invalid="true" @enderror>
                                <button class="btn line" type="button" wire:click="applyCoupon" wire:loading.attr="disabled">{{ __('store.coupon.apply') }}</button>
                            </div>
                        @endif
                        <p class="error" id="e-coupon" role="alert">@error('coupon'){{ $message }}@enderror</p>
                    </div>
                    {{-- The buyer agrees to the terms before confirming (docs/15-pre-launch.md, part 13.4, D-331). --}}
                    <label class="check"><input type="checkbox" wire:model="terms" aria-describedby="e-terms" @error('terms') aria-invalid="true" @enderror> <span>{!! __('store.checkout.terms', ['link' => '<a class="link" href="'.e(route('info.terms')).'" target="_blank" rel="noopener">'.e(__('store.checkout.terms_link')).'</a>']) !!}</span></label>
                    <p class="error" id="e-terms" role="alert">@error('terms'){{ $message }}@enderror</p>
                    @error('confirm')<p class="error" role="alert">{{ $message }}</p>@enderror
                    <div class="co-acts">
                        <button class="btn hot" type="submit" wire:loading.attr="disabled">{{ __('store.checkout.confirm') }}</button>
                        <button class="btn line" type="button" wire:click="back">{{ __('store.checkout.back') }}</button>
                    </div>
                </form>
            @endif
        </div>

        <aside class="sumbox">
            <details class="sd" wire:ignore.self>
                <summary>{{ __('store.cart.summary') }}</summary>
                {{-- One block per shipment, without the merchant's name (D-126). --}}
                @foreach ($review->shipments() as $n => $lines)
                    @if (count($review->shipments()) > 1)
                        <p class="small muted shiphead">{{ __('orders.shipment', ['n' => $n + 1]) }}@if ($review->freeShipping()) · {{ __('store.cart.shipping') }} {{ __('store.free_shipping.free') }}@elseif ($review->shippingKnown()) · {{ __('store.cart.shipping') }} <x-price :amount="\App\Support\Money::format($review->shipmentMinor($lines))" />@endif</p>
                    @endif
                    @foreach ($lines as $line)
                        <x-mini-line :name="$line->product->name" :label="$line->product->variantLabel" :images="$line->product->thumbs()" :art="$line->product->art" :qty="$line->qty" :total="\App\Support\Money::format($line->totalMinor())" />
                    @endforeach
                @endforeach
            </details>
            <x-cart-sums :review="$review" checkout />
        </aside>
    </div>
</div>
