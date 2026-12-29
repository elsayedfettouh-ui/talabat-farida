@extends('pages.info.layout')

{{-- The text comes from /admin/content (docs/15-pre-launch.md, part 13). --}}
@section('body')
    <x-content-body :body="$content" />
    {{-- Written here, so it stays when the text above is edited (docs/15-pre-launch.md, part 58.9, D-556). --}}
    <h2>{{ __('special.policy.returns_title') }}</h2>
    <p>{{ __('special.policy.returns_text') }} <a class="link" href="{{ route('request') }}#cancel">{{ __('special.policy.more') }}</a></p>
@endsection
