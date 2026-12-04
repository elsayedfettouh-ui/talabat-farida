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
                    <div class="fields">
                        @foreach (\App\Livewire\Checkout::FIELDS as $field)
                            @php($attrs = __('store.checkout.fields.'.$field))
                            <div @class(['full' => in_array($field, ['address', 'note'])])>
                                <label for="c-{{ $field }}">{{ $attrs['label'] }}</label>
                                @if ($field === 'note')
                                    <textarea class="input" id="c-note" wire:model="note" maxlength="300" aria-describedby="e-note" @error('note') aria-invalid="true" @enderror></textarea>
                                @else
                                    <input class="input" id="c-{{ $field }}" wire:model="{{ $field }}" maxlength="120" required
                                        autocomplete="{{ $attrs['autocomplete'] }}"
                                        @if ($field === 'phone') type="tel" inputmode="tel" dir="ltr" style="text-align:right" @endif
                                        aria-describedby="e-{{ $field }}" @error($field) aria-invalid="true" @enderror>
                                @endif
                                <span class="error" id="e-{{ $field }}">@error($field){{ $message }}@enderror</span>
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
                        @foreach (\App\Orders\Order::PAYMENTS as $method)
                            <label class="opt">
                                <input type="radio" name="pay" value="{{ $method }}" wire:model="pay">
                                <span><strong>{{ __('store.pay.'.$method.'.name') }}</strong><small>{{ __('store.pay.'.$method.'.text') }}</small></span>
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
                            {{ $name }}<br><bdi>{{ $phone }}</bdi><br>{{ implode('، ', [$city, $area, $address]) }}
                            @if ($note !== '')<br>{{ $note }}@endif
                        </div>
                        <button type="button" wire:click="goTo(1)" aria-label="{{ __('store.checkout.edit_delivery') }}">{{ __('store.checkout.edit') }}</button>
                    </div>
                    <div class="rev">
                        <div><h3>{{ __('store.checkout.payment') }}</h3>{{ __('store.pay.'.$pay.'.name') }}</div>
                        <button type="button" wire:click="goTo(2)" aria-label="{{ __('store.checkout.edit_payment') }}">{{ __('store.checkout.edit') }}</button>
                    </div>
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
                @foreach ($review->lines as $line)
                    <x-mini-line :name="$line->product->name" :art="$line->product->art" :qty="$line->qty" :total="\App\Support\Money::format($line->totalMinor())" />
                @endforeach
            </details>
            <dl>
                <dt>{{ __('store.cart.total') }}</dt><dd><x-price :amount="\App\Support\Money::format($review->totalMinor)" /></dd>
                <dt>{{ __('store.cart.shipping') }}</dt><dd>{{ __('store.cart.shipping_later') }}</dd>
            </dl>
        </aside>
    </div>
</div>
