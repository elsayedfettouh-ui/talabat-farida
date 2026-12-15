{{-- An editable page body: intro paragraphs, then sections with a title, paragraphs, points and
     an optional link line (docs/15-pre-launch.md, part 13, D-333, D-339). Text only: no HTML. --}}
@props(['body'])
@foreach ($body['intro'] as $text)
    <p>{{ $text }}</p>
@endforeach
@foreach ($body['sections'] as $section)
    @if ($section['title'] !== '')
        <h2>{{ $section['title'] }}</h2>
    @endif
    @foreach ($section['text'] as $text)
        <p>{{ $text }}</p>
    @endforeach
    @if ($section['list'])
        <ul>
            @foreach ($section['list'] as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ul>
    @endif
    @if ($section['link'])
        <x-content-link :to="$section['link']" />
    @endif
@endforeach
