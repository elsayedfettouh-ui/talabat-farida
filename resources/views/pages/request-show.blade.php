{{-- One special request as its buyer sees it: the state, the store's price, and WhatsApp (docs/15-pre-launch.md, part 58, D-548). --}}
@extends('layouts.app')

@section('title', __('special.number').' '.$request->number)
@section('noindex', true)

@section('content')
    @php($current = $request->status->step())
    @php($chat = \App\Orders\SpecialRequests::buyerLink($request))
    <main class="wrap" style="padding-block-start:32px">
        <div class="trk">
            @if (session('special.sent'))
                <div class="note" role="status" style="margin-block-end:20px"><p><strong>{{ __('special.sent') }}.</strong> {{ __('special.keep') }}</p></div>
            @endif
            <div class="head">
                <div>
                    <h1 tabindex="-1" style="font-size:clamp(24px,3vw,32px)">{{ __('special.number') }} <bdi class="num">{{ $request->number }}</bdi></h1>
                    <span class="muted">{{ __('store.track.date') }} <bdi class="num">{{ $request->created_at->display()->format('Y/m/d') }}</bdi></span>
                </div>
                <span class="st {{ $request->status->colour() }}">{{ $request->status->label() }}</span>
            </div>

            @if ($current === null)
                <p class="note">{{ __('special.cancelled', ['reason' => $request->cancel_reason]) }}</p>
                @include('partials.special-refund')
            @else
                <section class="ship">
                    <ol class="tl">
                        @foreach (\App\Enums\SpecialRequestStatus::STEPS as $i => $step)
                            <li @class(['done' => $i <= $current]) @if ($i === $current) aria-current="step" @endif>
                                <span class="dot">
                                    @if ($i <= $current)
                                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg>
                                    @endif
                                </span>
                                <div>
                                    <strong>{{ $step->label() }}</strong>
                                    <span class="small muted num">{{ $i <= $current ? $request->reachedAt($step)?->display()->format('Y/m/d') : __('store.track.not_yet') }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            <div class="rev"><div><h3>{{ __('special.your_item') }}</h3><span class="pre" dir="auto" style="overflow-wrap:anywhere;white-space:pre-line">{{ $request->item }}</span></div></div>
            @if ($request->price !== null && $current !== null)
                <div class="rev"><div>
                    <h3>{{ __('special.offer') }}</h3>
                    {{ __('special.price') }}: <strong><x-amount :stored="$request->price" /></strong><br>
                    {{ $request->paid() === null ? __('special.deposit', ['percent' => $request->deposit_percent]) : __('special.paid') }}: <x-amount :stored="$request->paid() ?? $request->deposit" /><br>
                    {{ __('special.rest') }}: <x-amount :stored="$request->rest()" /><br>
                    <span class="small muted">{{ __($request->free_delivery ? 'special.delivery_free' : 'special.delivery_apart') }} {{ __('special.within', ['days' => \App\Support\Language::days($request->days ?: \App\Orders\SpecialRequests::days())]) }}@if ($request->status->priceOpen()) {{ __('special.confirm_first') }}@endif</span><br>
                    <a class="link small" href="{{ route('request') }}#cancel">{{ __('special.policy.more') }}</a>
                </div></div>
            @endif

            <div class="co-acts">
                @if ($chat)
                    <a class="btn" href="{{ $chat }}" target="_blank" rel="noopener">{{ __('special.chat') }}</a>
                @endif
                <x-button :href="route('request')" variant="line">{{ __('special.again') }}</x-button>
            </div>
        </div>
    </main>
@endsection
