{{-- One buyer and saved addresses (docs/08-admin.md, part 2.10), and removing their data on request (D-160). --}}
@extends('layouts.panel', ['area' => __('panel.admin.area'), 'logout' => route('admin.logout'), 'nav' => true])

@section('title', ($customer->email ?? $customer->phone).' | '.__('admin.customers.title'))

@section('content')
    <p class="crumbs"><a class="link" href="{{ route('admin.customers') }}">{{ __('admin.customers.title') }}</a></p>
    <h1 tabindex="-1"><bdi>{{ $customer->email ?? $customer->phone }}</bdi></h1>
    <section class="pbox">
        <dl class="pdl">
            <div><dt>{{ __('admin.customers.name') }}</dt><dd>{{ $customer->name ?? '—' }}</dd></div>
            <div><dt>{{ __('admin.customers.phone') }}</dt><dd><bdi class="num">{{ $customer->phone ?? '—' }}</bdi></dd></div>
            <div><dt>{{ __('admin.customers.registered') }}</dt><dd class="num">{{ $customer->created_at->display()->format('Y-m-d') }}</dd></div>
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
    <section class="pbox">
        <h2>{{ __('admin.customers.orders') }} <span class="num">({{ $orders->count() }})</span></h2>
        @if ($orders->isEmpty())
            <p class="muted">{{ __('admin.customers.no_orders') }}</p>
        @else
            <ul class="plist">
                @foreach ($orders as $o)
                    <li>
                        @may('orders')
                            <a class="link" href="{{ route('admin.orders.show', $o->number) }}">{{ __('admin.orders.order_no') }} <bdi class="num">{{ $o->number }}</bdi></a>
                        @else
                            <span>{{ __('admin.orders.order_no') }} <bdi class="num">{{ $o->number }}</bdi></span>
                        @endmay
                        <span class="num">{{ $o->created_at->display()->format('Y-m-d') }}</span>
                        <x-amount :stored="$o->total" />
                        <x-order-badge :status="$o->status()" />
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
    @may('primary')
        <livewire:admin.erase-customer :customer="$customer" />
    @endmay
@endsection
