@extends('pages.info.layout')

{{-- The texts come from /admin/content (docs/15-pre-launch.md, part 13), and the table from /admin/shipping. --}}
@section('body')
    <x-content-body :body="$content" />
    <h2>المحافظات والأسعار</h2>
    @if ($governorates->isEmpty())
        <p>التوصيل غير متاح بعد، تواصل معنا من صفحة <a class="link" href="{{ route('info.contact') }}">تواصل معنا</a>.</p>
    @else
        <table>
            <thead><tr><th>المحافظة</th><th>سعر الشحن</th>@if ($extra)<th>{{ __('store.info.shipping_extra') }}</th>@endif<th>مدة التوصيل</th></tr></thead>
            <tbody>
                @foreach ($governorates as $g)
                    <tr><td>{{ $g->name }}</td><td><x-amount :stored="$g->shipping_fee" /></td>@if ($extra)<td><x-amount :stored="$g->extra_kg_fee" /></td>@endif<td>{{ $g->delivery_days ?: '—' }}</td></tr>
                @endforeach
            </tbody>
        </table>
        {{-- By weight, and a product may have its own price (docs/14-egypt.md, part 5.1). --}}
        @if ($extra)
            <p>{{ __('store.info.shipping_weight', ['kg' => $baseKg]) }}</p>
        @endif
        @if ($ownPrices)
            <p>{{ __('store.info.shipping_own') }}</p>
        @endif
        @if ($taxRate)
            <p>{{ __('store.info.shipping_tax', ['rate' => $taxRate]) }}</p>
        @endif
    @endif
    @if ($content['fields']['after_table'] !== '')
        <p>{{ $content['fields']['after_table'] }}</p>
    @endif
    @if ($carrier)
        <h2>شركة الشحن</h2>
        <p>{{ $carrier }}</p>
    @endif
    <p class="note">@if ($content['fields']['note'] !== ''){{ $content['fields']['note'] }} @endif<a class="link" href="{{ route('track') }}">{{ __('store.content.links.track') }}</a></p>
@endsection
