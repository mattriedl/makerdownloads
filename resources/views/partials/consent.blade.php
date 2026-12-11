{{--
    Cookie consent banner and settings panel (App\Support\Consent, resources/js/consent.js).
    Both start hidden; the script shows the banner until the visitor has made a choice.
    "Reject all" sits beside "Accept all" with the same weight, as EU regulators expect.
--}}
@php
    $siteName = setting('site_name', config('app.name'));
    $pages = app(\App\Support\SiteData::class)->footerPages();
    $cookiePage = $pages->firstWhere('slug', 'cookie-policy');
    $privacyPage = $pages->firstWhere('slug', 'privacy-policy');
@endphp
<script type="application/json" id="consent-config">@json(\App\Support\Consent::config())</script>

<section id="consent-banner" class="consent-banner" role="region" aria-labelledby="consent-banner-title" hidden>
    <div class="consent-card">
        <div class="consent-copy">
            <p id="consent-banner-title" class="consent-title">Cookies on {{ $siteName }}</p>
            <p class="consent-text" data-consent-region="optin">
                We use essential cookies to run the site and keep you signed in. With your permission, we'd also like to use
                analytics cookies to see which pages are useful, and let our ad partners use cookies to show and measure ads.
                Nothing optional is set until you choose.
            </p>
            <p class="consent-text" data-consent-region="optout" hidden>
                We use essential cookies to run the site and keep you signed in, plus analytics cookies and ad partners'
                cookies to see which pages are useful and to show and measure ads. You can turn these off at any time, which also opts you
                out of the sale or sharing of your personal information.
            </p>
            <p class="consent-links">
                @if ($cookiePage)<a href="{{ route('pages.show', 'cookie-policy') }}">Cookie policy</a>@endif
                @if ($privacyPage)<a href="{{ route('pages.show', 'privacy-policy') }}">Privacy policy</a>@endif
            </p>
        </div>
        <div class="consent-actions">
            <button type="button" class="consent-btn consent-btn-secondary" data-consent-action="customize">Customize</button>
            <button type="button" class="consent-btn consent-btn-equal" data-consent-action="reject_all">Reject all</button>
            <button type="button" class="consent-btn consent-btn-equal" data-consent-action="accept_all">Accept all</button>
        </div>
    </div>
</section>

<dialog id="consent-dialog" class="consent-dialog" aria-labelledby="consent-dialog-title">
    <form method="dialog" class="consent-dialog-body">
        <div class="consent-dialog-head">
            <h2 id="consent-dialog-title" class="consent-title">Cookie settings</h2>
            <button type="button" class="consent-close" data-consent-action="close" aria-label="Close">
                <x-ui-icon name="x" class="size-5"/>
            </button>
        </div>
        <p class="consent-text">Choose which cookies {{ $siteName }} may use. You can change this at any time from "Cookie settings" at the bottom of every page.</p>

        <p class="consent-note" data-consent-optout-note hidden>
            <strong>Do Not Sell or Share My Personal Information.</strong> Turning off advertising cookies stops our ad partners from
            receiving information about your visit for cross-context behavioral advertising. Your choice is saved in this browser.
        </p>
        <p class="consent-note" data-consent-gpc hidden>
            Your browser sent a Global Privacy Control signal, so we've treated it as a request to opt out of the sale or sharing of
            your information and switched advertising cookies off.
        </p>

        <ul class="consent-list">
            <li class="consent-row">
                <div>
                    <p class="consent-row-title">Strictly necessary <span class="consent-always">Always on</span></p>
                    <p class="consent-row-text">Keep the site working and secure: your session and sign-in (including "remember me"),
                        form protection, download countdowns, Cloudflare's bot protection, spam checks on forms, and this cookie choice.
                        They can't be switched off here.</p>
                </div>
                <span class="consent-switch is-locked" aria-hidden="true"><span></span></span>
            </li>
            @foreach (\App\Support\Consent::CATEGORIES as $key => $category)
                <li class="consent-row">
                    <div>
                        <label for="consent-{{ $key }}" class="consent-row-title">{{ $category['label'] }}</label>
                        <p class="consent-row-text" id="consent-{{ $key }}-text">{{ $category['description'] }}</p>
                    </div>
                    <input type="checkbox" id="consent-{{ $key }}" name="consent-{{ $key }}" class="consent-switch" role="switch" aria-describedby="consent-{{ $key }}-text">
                </li>
            @endforeach
        </ul>

        <div class="consent-actions consent-dialog-actions">
            <button type="button" class="consent-btn consent-btn-secondary" data-consent-action="opt_out">Opt out of sale or sharing</button>
            <button type="button" class="consent-btn consent-btn-equal" data-consent-action="reject_all">Reject all</button>
            <button type="button" class="consent-btn consent-btn-equal" data-consent-action="custom">Save choices</button>
            <button type="button" class="consent-btn consent-btn-equal" data-consent-action="accept_all">Accept all</button>
        </div>
        <p class="consent-links">
            @if ($cookiePage)<a href="{{ route('pages.show', 'cookie-policy') }}">Cookie policy</a>@endif
            @if ($privacyPage)<a href="{{ route('pages.show', 'privacy-policy') }}">Privacy policy</a>@endif
        </p>
    </form>
</dialog>
