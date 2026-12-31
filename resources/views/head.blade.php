{{--
    Möglichst weit oben im <head> einbinden: @include('moonshine-cookie-consent::head')
    Setzt die Standard-Einwilligung (Consent Mode v2) und lädt den Google Tag Manager
    nur nach Einwilligung (Basic Consent Mode).
--}}
@php
    $consentState = app(\SchilinskiAlexander\MoonShineCookieConsent\Support\ConsentState::class);
    $consentDefaults = [
        ...\SchilinskiAlexander\MoonShineCookieConsent\Support\ConsentState::defaults(),
        'wait_for_update' => (int) config('moonshine-cookie-consent.wait_for_update', 500),
    ];
    $gtmId = \SchilinskiAlexander\MoonShineCookieConsent\Support\ConsentState::gtmId();
@endphp
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag() { dataLayer.push(arguments); }
    gtag('consent', 'default', @json($consentDefaults));
    gtag('set', 'ads_data_redaction', true);
    @if ($consentState->decided())
        gtag('consent', 'update', @json(\SchilinskiAlexander\MoonShineCookieConsent\Support\ConsentState::consentMode($consentState->choices())));
    @endif
</script>
@if ($gtmId)
    {{--
        Der GTM wird erst geladen, wenn eine nicht notwendige Kategorie erlaubt ist:
        sofort bei gespeicherter Einwilligung, sonst durch den Banner nach der Zustimmung.
        Ohne Einwilligung gibt es keine Verbindung zu Google.
    --}}
    <script>
        window.cookieConsentLoadGtm = function () {
            if (window.cookieConsentGtmLoaded) { return; }
            window.cookieConsentGtmLoaded = true;
            (function (w, d, s, l, i) {
                w[l] = w[l] || []; w[l].push({'gtm.start': new Date().getTime(), event: 'gtm.js'});
                var f = d.getElementsByTagName(s)[0], j = d.createElement(s), dl = l != 'dataLayer' ? '&l=' + l : '';
                j.async = true; j.src = 'https://www.googletagmanager.com/gtm.js?id=' + i + dl; f.parentNode.insertBefore(j, f);
            })(window, document, 'script', 'dataLayer', @json($gtmId));
        };
        @if ($consentState->hasOptionalConsent())
            window.cookieConsentLoadGtm();
        @endif
    </script>
@endif
