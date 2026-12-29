{{-- The cancel terms one special request was offered with, which may be older than the ones in the store now
     (docs/15-pre-launch.md, part 58.10, D-557). $request --}}
<div class="small muted" style="margin-block-start:8px">
    {{ __('special.policy.yours') }}
    <ul style="margin:4px 0;padding-inline-start:20px;list-style:disc">
        @foreach (\App\Orders\SpecialRefund::terms($request) as $line)
            <li>{{ $line }}</li>
        @endforeach
    </ul>
    <a class="link" href="{{ route('request') }}#cancel">{{ __('special.policy.more') }}</a>
</div>
