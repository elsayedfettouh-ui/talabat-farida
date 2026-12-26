@props(['open' => true])
{{-- The cookie consent bar on store pages (docs/15-pre-launch.md, part 22.3, D-403). Shown until the buyer chooses,
     and again from "cookie settings" in the footer. resources/js/tracking.js keeps the choice and loads the tools. --}}
<section class="consent" id="consent" aria-labelledby="consent-text" @unless ($open) hidden @endunless>
    <div class="wrap consent-in">
        <p id="consent-text">{{ __('store.consent.text') }} <a class="link" href="{{ route('info.privacy') }}">{{ __('store.consent.privacy') }}</a></p>
        <div class="consent-acts">
            <button class="btn" type="button" data-consent="yes">{{ __('store.consent.yes') }}</button>
            <button class="btn line" type="button" data-consent="no">{{ __('store.consent.no') }}</button>
        </div>
    </div>
</section>
@if ($ga = \App\Support\Tracking::gaId())
    {{-- Google's own off switch (docs/10-testing.md, part 7, BUG-014). Without it, its script writes its cookie again on leaving the page, after
         tracking.js deleted it, and counts what the buyer does on this page after the "no". It is set in the capture
         phase, so before tracking.js hears the click. Inline, as public/build is not in git. --}}
    <script>
        document.addEventListener('click', (event) => {
            const choice = event.target.closest('[data-consent]');
            if (choice) window['ga-disable-{{ $ga }}'] = choice.dataset.consent !== 'yes';
        }, true);
    </script>
@endif
