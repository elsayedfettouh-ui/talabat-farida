{{-- News and offers moving under the header of every store page, above the home banner (D-532); the texts come from /admin/content/ticker
     (docs/15-pre-launch.md, part 47, D-531). No text, no bar. Styles are here because public/build is not in git. --}}
@php
    $lines = \App\Content\Content::ticker();
    // Short texts are repeated until one half fills a wide screen, so the bar has no empty stretch.
    // The time follows the length, so any text moves at the same reading speed.
    $letters = array_sum(array_map(fn ($line) => mb_strlen($line) + 8, $lines));
    $times = $lines ? (int) ceil(260 / $letters) : 0;
    $seconds = (int) ceil($letters * $times * 0.16);
@endphp
@if ($lines)
    <style>
        .ticker { overflow: hidden; background: var(--tag); color: var(--ink); font-size: 15px; font-weight: 600; }
        .ticker-track { display: flex; inline-size: max-content; animation: ticker linear infinite; }
        .ticker ul { display: flex; flex: none; justify-content: space-around; min-inline-size: 100vw; margin: 0; padding: 0; list-style: none; }
        .ticker li { display: flex; align-items: center; padding-block: 8px; white-space: nowrap; }
        .ticker li::after { content: ""; inline-size: 6px; block-size: 6px; margin-inline: 28px; border-radius: 50%; background: currentColor; }
        /* Arabic reads from the right, so the line enters from the left with its first word ahead; English the other way. */
        @keyframes ticker { to { transform: translateX({{ \App\Support\Language::english() ? '-50%' : '50%' }}); } }
        .ticker:hover .ticker-track, .ticker:active .ticker-track { animation-play-state: paused; }
        @media (prefers-reduced-motion: reduce) {
            .ticker-track { inline-size: auto; animation: none; }
            .ticker ul { flex: 1; flex-direction: column; min-inline-size: 0; padding-inline: 16px; }
            .ticker li { justify-content: center; white-space: normal; text-align: center; }
            .ticker li::after, .ticker [aria-hidden="true"] { display: none; }
        }
    </style>
    <section class="ticker" aria-label="{{ __('store.ticker.label') }}">
        <div class="ticker-track" style="animation-duration: {{ $seconds }}s">
            <ul>
                @for ($i = 0; $i < $times; $i++)
                    @foreach ($lines as $line)
                        <li @if ($i > 0) aria-hidden="true" @endif>{{ $line }}</li>
                    @endforeach
                @endfor
            </ul>
            <ul aria-hidden="true">
                @for ($i = 0; $i < $times; $i++)
                    @foreach ($lines as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                @endfor
            </ul>
        </div>
    </section>
@endif
