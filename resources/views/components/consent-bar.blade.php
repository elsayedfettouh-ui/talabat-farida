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
