{{-- "Order from the Gulf" (docs/15-pre-launch.md, part 58, D-545). Existing styles only, so it needs no new public/build. --}}
@extends('layouts.app')

@section('title', __('special.title'))
@section('description', __('special.description'))
@push('head')
    <x-share-tags :title="__('special.title')" :description="__('special.description')" />
@endpush

@section('content')
    <main class="wrap">
        <x-breadcrumb :items="[[__('special.title'), null]]" />
        <div class="trk">
            <h1 tabindex="-1" style="font-size:clamp(24px,3vw,32px)">{{ __('special.title') }}</h1>
            <p style="margin-block:8px 16px">{{ __('special.intro') }}</p>
            <h2 style="font-size:18px">{{ __('special.how') }}</h2>
            <ol style="margin:8px 0 12px;padding-inline-start:22px;list-style:decimal">
                @foreach (__('special.steps') as $step)
                    <li>{{ strtr($step, [':percent' => $percent, ':days' => $days]) }}</li>
                @endforeach
            </ol>
            <p class="small muted">{{ __('special.note') }}</p>
            <livewire:special-request-form :item="$item" />
            {{-- What the buyer agrees to with the deposit (part 58.9, D-554, D-556); WhatsApp links here. --}}
            <section id="cancel" style="margin-block-start:28px;scroll-margin-block-start:220px">
                <h2 style="font-size:18px">{{ \App\Orders\CancelTerms::title() }}</h2>
                <ul style="margin:8px 0 0;padding-inline-start:22px;list-style:disc">
                    @foreach (\App\Orders\CancelTerms::lines() as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                </ul>
                <p class="small muted" style="margin-block-start:8px">{{ __('special.policy.new_only') }}</p>
            </section>
        </div>
    </main>
@endsection
