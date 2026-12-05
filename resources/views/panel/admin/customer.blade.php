{{-- One buyer and saved addresses, to read only (docs/08-admin.md, part 2.10). --}}
@extends('layouts.panel', ['area' => __('panel.admin.area'), 'logout' => route('admin.logout'), 'nav' => true])

@section('title', $customer->phone.' | '.__('admin.customers.title'))

@section('content')
    <p class="crumbs"><a class="link" href="{{ route('admin.customers') }}">{{ __('admin.customers.title') }}</a></p>
    <h1 tabindex="-1"><bdi class="num">{{ $customer->phone }}</bdi></h1>
    <section class="pbox">
        <dl class="pdl">
            <div><dt>{{ __('admin.customers.name') }}</dt><dd>{{ $customer->name ?? '—' }}</dd></div>
            <div><dt>{{ __('admin.customers.registered') }}</dt><dd class="num">{{ $customer->created_at->format('Y-m-d') }}</dd></div>
        </dl>
    </section>
    <section class="pbox">
        <h2>{{ __('admin.customers.addresses') }}</h2>
        @if ($customer->addresses->isEmpty())
            <p class="muted">{{ __('admin.customers.no_addresses') }}</p>
        @else
            <ul class="plist">
                @foreach ($customer->addresses as $a)
                    <li><span>{{ $a->name }} — <bdi class="num">{{ $a->phone }}</bdi> — {{ $a->city }}، {{ $a->area }}، {{ $a->address }}</span></li>
                @endforeach
            </ul>
        @endif
    </section>
    <p class="note">{{ __('admin.customers.orders_later') }}</p>
@endsection
