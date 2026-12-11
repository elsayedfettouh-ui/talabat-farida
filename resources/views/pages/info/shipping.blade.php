@extends('pages.info.layout')

@section('body')
    <p>كل ما تحتاج معرفته عن توصيل طلبك.</p>
    <h2>المحافظات والأسعار</h2>
    @if ($governorates->isEmpty())
        <p>التوصيل غير متاح بعد، تواصل معنا من صفحة <a class="link" href="{{ route('info.contact') }}">تواصل معنا</a>.</p>
    @else
        <table>
            <thead><tr><th>المحافظة</th><th>سعر الشحن</th><th>مدة التوصيل</th></tr></thead>
            <tbody>
                @foreach ($governorates as $g)
                    <tr><td>{{ $g->name }}</td><td><x-amount :stored="$g->shipping_fee" /></td><td>{{ $g->delivery_days ?: '—' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif
    <p>يُحسب الشحن مرة واحدة لكل شحنة في الطلب، والدفع عند الاستلام.</p>
    @if ($carrier)
        <h2>شركة الشحن</h2>
        <p>{{ $carrier }}</p>
    @endif
    <p class="note">يمكنك متابعة طلبك من <a class="link" href="{{ route('track') }}">تتبع الطلب</a>.</p>
@endsection
