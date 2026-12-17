{{-- Five stars filled to $value tenths (43 = 4.3), and the count when given (docs/15-pre-launch.md, part 30). --}}
@props(['value', 'count' => null])
<span {{ $attributes->class('stars') }}>
    <span class="stars-row" role="img" aria-label="{{ $count === null ? __('ratings.aria', ['value' => \App\Orders\Ratings::format($value)]) : trans_choice('ratings.aria_count', $count, ['value' => \App\Orders\Ratings::format($value), 'count' => $count]) }}">
        <span class="stars-on" style="width:{{ $value * 2 }}%" aria-hidden="true">★★★★★</span><span aria-hidden="true">★★★★★</span>
    </span>
    @if ($count !== null)
        <span class="num" aria-hidden="true">{{ \App\Orders\Ratings::format($value) }}</span> <span class="muted num" aria-hidden="true">({{ $count }})</span>
    @endif
</span>
