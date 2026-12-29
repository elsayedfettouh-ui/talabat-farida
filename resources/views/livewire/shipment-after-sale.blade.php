<div class="aftersale">
    {{-- Return request (docs/15-pre-launch.md, part 29). --}}
    @if ($request?->status === \App\Models\ReturnRequest::PENDING)
        <p class="note">{{ __('returns.waiting') }}</p>
    @elseif ($request?->status === \App\Models\ReturnRequest::REJECTED && ! $asking)
        <p class="note">{{ __('returns.rejected', ['reason' => $request->reject_reason]) }}</p>
    @endif

    @if ($canAsk && ! $asking)
        <p class="small muted">{{ trans_choice('returns.days_left', $daysLeft, ['n' => $daysLeft]) }}
            <button class="link" type="button" wire:click="ask">{{ __('returns.ask') }}</button></p>
    @endif

    @if ($asking)
        <form class="asform" wire:submit="sendReturn" novalidate>
            <h3 tabindex="-1">{{ __('returns.title') }}</h3>
            <fieldset class="asgroup">
                <legend>{{ __('returns.which') }}</legend>
                @foreach ($part->items as $item)
                    <label class="check"><input type="checkbox" value="{{ $item->id }}" wire:model="items"> <span>{{ $item->shownName() }}@if ($item->variant_name) — {{ $item->shownVariant() }}@endif <span class="muted num">× {{ $item->qty }}</span></span></label>
                @endforeach
                <span class="error" role="alert">@error('items'){{ $message }}@enderror</span>
            </fieldset>
            <fieldset class="opts asgroup">
                <legend class="f-label">{{ __('returns.why') }}</legend>
                @foreach (\App\Models\ReturnRequest::reasons($part) as $r)
                    <label class="opt"><input type="radio" name="reason-{{ $part->id }}" value="{{ $r }}" wire:model="reason"> <span><strong>{{ __('returns.reasons.'.$r) }}</strong></span></label>
                @endforeach
                <span class="error" role="alert">@error('reason'){{ $message }}@enderror</span>
            </fieldset>
            <div class="asgroup">
                <label class="f-label" for="rn-{{ $part->id }}">{{ __('returns.note') }}</label>
                <textarea class="input" id="rn-{{ $part->id }}" rows="3" maxlength="500" wire:model="note" aria-describedby="rn-e-{{ $part->id }}"></textarea>
                <span class="error" id="rn-e-{{ $part->id }}">@error('note'){{ $message }}@enderror</span>
            </div>
            @error('return')<p class="error" role="alert">{{ $message }}</p>@enderror
            <div class="co-acts">
                <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('returns.send') }}</button>
                <button class="btn line" type="button" wire:click="close">{{ __('returns.cancel') }}</button>
            </div>
        </form>
    @endif

    {{-- Ratings, one per line of a delivered shipment (part 30). --}}
    @if ($delivered)
        <ul class="asrates">
            @foreach ($part->items as $item)
                @php($mine = $ratings->get($item->id))
                @if ($mine)
                    <li>
                        <span>{{ __('ratings.yours', ['name' => $item->shownName()]) }}</span>
                        <x-stars :value="$mine->stars * 10" />
                        <span class="small muted">{{ __('ratings.status.'.$mine->status) }}</span>
                    </li>
                @elseif (\App\Orders\Ratings::canRate($item, $part->status))
                    <li>
                        @if ($rating === $item->id)
                            <form class="asform" wire:submit="sendRating" novalidate>
                                <h3 tabindex="-1">{{ __('ratings.title', ['name' => $item->shownName()]) }}</h3>
                                <fieldset class="starpick">
                                    <legend class="f-label">{{ __('ratings.stars') }}</legend>
                                    <span class="starrow">
                                    @foreach (range(5, 1) as $n)
                                        <input type="radio" id="st-{{ $item->id }}-{{ $n }}" name="stars-{{ $item->id }}" value="{{ $n }}" wire:model="stars">
                                        <label for="st-{{ $item->id }}-{{ $n }}" title="{{ trans_choice('ratings.star_label', $n, ['n' => $n]) }}"><span aria-hidden="true">★</span><span class="sr">{{ trans_choice('ratings.star_label', $n, ['n' => $n]) }}</span></label>
                                    @endforeach
                                    </span>
                                </fieldset>
                                <span class="error" role="alert">@error('stars'){{ $message }}@enderror</span>
                                <label class="f-label" for="rc-{{ $item->id }}">{{ __('ratings.comment') }}</label>
                                <textarea class="input" id="rc-{{ $item->id }}" rows="3" maxlength="1000" wire:model="comment"></textarea>
                                <span class="error">@error('comment'){{ $message }}@enderror</span>
                                <p class="small muted">{{ __('ratings.hint') }}</p>
                                @error('rating')<p class="error" role="alert">{{ $message }}</p>@enderror
                                <div class="co-acts">
                                    <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('ratings.send') }}</button>
                                    <button class="btn line" type="button" wire:click="close">{{ __('ratings.cancel') }}</button>
                                </div>
                            </form>
                        @else
                            <button class="link" type="button" wire:click="rate({{ $item->id }})">{{ __('ratings.rate', ['name' => $item->shownName()]) }}</button>
                        @endif
                    </li>
                @endif
            @endforeach
        </ul>
    @endif
</div>
