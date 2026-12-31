{{--
    Am Ende von <body> einbinden: @include('moonshine-cookie-consent::banner')
    Jedes Element mit dem Attribut data-cookie-settings öffnet die Einstellungen erneut
    (z. B. @include('moonshine-cookie-consent::settings-link') im Footer).
--}}
@use('SchilinskiAlexander\MoonShineCookieConsent\Support\ConsentState')
@php
    $consentState = app(ConsentState::class);
    $categories = ConsentState::categories();
    $privacyUrl = ConsentState::privacyUrl();
    $imprintUrl = ConsentState::imprintUrl();
    $t = static fn (string $key, array $replace = []): string => (string) __("moonshine-cookie-consent::consent.{$key}", $replace);
    $consentConfig = [
        'cookieName' => ConsentState::cookieName(),
        'version' => ConsentState::version(),
        'lifetimeDays' => (int) config('moonshine-cookie-consent.lifetime_days', 365),
        'endpoint' => config('moonshine-cookie-consent.log_consents', true) ? route('cookie-consent.store') : null,
        'consentId' => $consentState->consentId(),
        'categories' => array_map(static fn (array $category): array => [
            'required' => (bool) ($category['required'] ?? false),
            'consent' => array_values($category['consent'] ?? []),
            'cookies' => array_values($category['cookies'] ?? []),
        ], $categories),
    ];
@endphp
<section id="cookie-consent"
         class="fixed inset-x-0 bottom-0 z-50 border-t bg-white p-4 shadow-lg"
         role="dialog" aria-modal="false" aria-labelledby="cookie-consent-title" aria-describedby="cookie-consent-text"
         @if ($consentState->decided()) hidden @endif>
    <div class="mx-auto max-w-4xl text-sm text-gray-800">
        <h2 id="cookie-consent-title" class="mb-1 text-base font-semibold">{{ $t('title') }}</h2>
        <p id="cookie-consent-text" class="mb-3">{{ $t('text') }}</p>

        <details class="mb-3" data-cookie-details>
            <summary class="cursor-pointer font-medium">{{ $t('settings') }}</summary>
            <ul class="mt-2 space-y-2">
                @foreach ($categories as $key => $category)
                    <li>
                        <label class="flex items-start gap-2">
                            <input type="checkbox" name="cookie_category" value="{{ $key }}" class="mt-1"
                                   @checked($consentState->has($key))
                                   @disabled($category['required'] ?? false)>
                            <span>
                                <span class="font-medium">{{ $t("categories.{$key}.label") }}</span>
                                @if ($category['required'] ?? false)
                                    <span class="text-gray-600">({{ $t('always_active') }})</span>
                                @endif
                                <span class="block text-gray-600">{{ $t("categories.{$key}.description") }}</span>
                            </span>
                        </label>
                    </li>
                @endforeach
            </ul>
        </details>

        <div class="flex flex-wrap items-center gap-2">
            {{-- Ablehnen ist so einfach wie Zustimmen (gleichwertige Buttons). --}}
            <button type="button" data-cookie-accept="all" class="rounded border border-gray-900 bg-gray-900 px-4 py-2 text-white">{{ $t('accept_all') }}</button>
            <button type="button" data-cookie-accept="necessary" class="rounded border border-gray-900 bg-gray-900 px-4 py-2 text-white">{{ $t('reject') }}</button>
            <button type="button" data-cookie-accept="selection" class="rounded border border-gray-900 px-4 py-2">{{ $t('save_selection') }}</button>

            @if ($privacyUrl || $imprintUrl)
                <span class="ml-auto flex gap-3">
                    @if ($privacyUrl)<a href="{{ $privacyUrl }}">{{ $t('privacy') }}</a>@endif
                    @if ($imprintUrl)<a href="{{ $imprintUrl }}">{{ $t('imprint') }}</a>@endif
                </span>
            @endif
        </div>
    </div>
</section>
<script>
    (function () {
        var cfg = @json($consentConfig);
        var root = document.getElementById('cookie-consent');
        if (!root) { return; }

        function uuid() {
            if (window.crypto && crypto.randomUUID) { return crypto.randomUUID(); }
            return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
                var r = Math.random() * 16 | 0;
                return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
            });
        }

        function readCookie(name) {
            var match = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '=([^;]*)'));
            return match ? decodeURIComponent(match[1]) : null;
        }

        // Cookies einer abgelehnten Kategorie entfernen (auch für die Hauptdomain).
        function removeCookies(patterns) {
            var host = location.hostname.replace(/^www\./, '');
            document.cookie.split('; ').forEach(function (entry) {
                var name = entry.split('=')[0];
                patterns.forEach(function (pattern) {
                    var regex = new RegExp('^' + pattern.replace(/[.+?^${}()|[\]\\]/g, '\\$&').replace(/\*/g, '.*') + '$');
                    if (regex.test(name)) {
                        ['', '; domain=' + host, '; domain=.' + host].forEach(function (domain) {
                            document.cookie = name + '=; Max-Age=0; Path=/' + domain;
                        });
                    }
                });
            });
        }

        function save(mode) {
            var choices = {};
            Object.keys(cfg.categories).forEach(function (key) {
                var category = cfg.categories[key];
                if (category.required || mode === 'all') { choices[key] = true; return; }
                if (mode === 'necessary') { choices[key] = false; return; }
                var box = root.querySelector('input[name="cookie_category"][value="' + key + '"]');
                choices[key] = !!(box && box.checked);
            });

            cfg.consentId = cfg.consentId || uuid();
            var value = JSON.stringify({ v: cfg.version, id: cfg.consentId, c: choices, t: Math.floor(Date.now() / 1000) });
            document.cookie = cfg.cookieName + '=' + encodeURIComponent(value)
                + '; Max-Age=' + (cfg.lifetimeDays * 86400) + '; Path=/; SameSite=Lax'
                + (location.protocol === 'https:' ? '; Secure' : '');

            var update = {};
            Object.keys(cfg.categories).forEach(function (key) {
                cfg.categories[key].consent.forEach(function (type) { update[type] = choices[key] ? 'granted' : 'denied'; });
                if (!choices[key]) { removeCookies(cfg.categories[key].cookies); }
            });
            gtag('consent', 'update', update);
            window.dataLayer.push({ event: 'cookie_consent_update', cookie_consent: choices });

            // GTM erst jetzt laden, wenn mindestens eine nicht notwendige Kategorie erlaubt wurde.
            var optional = Object.keys(cfg.categories).some(function (key) {
                return !cfg.categories[key].required && choices[key];
            });
            if (optional && typeof window.cookieConsentLoadGtm === 'function') { window.cookieConsentLoadGtm(); }

            if (cfg.endpoint) {
                var xsrf = readCookie('XSRF-TOKEN');
                fetch(cfg.endpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    keepalive: true,
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-XSRF-TOKEN': xsrf || '' },
                    body: JSON.stringify({ id: cfg.consentId, version: cfg.version, choices: choices, url: location.href })
                }).catch(function () {});
            }

            root.hidden = true;
            document.dispatchEvent(new CustomEvent('cookie-consent:updated', { detail: choices }));
        }

        root.addEventListener('click', function (event) {
            var button = event.target.closest('[data-cookie-accept]');
            if (button) { save(button.getAttribute('data-cookie-accept')); }
        });

        document.addEventListener('click', function (event) {
            var trigger = event.target.closest('[data-cookie-settings]');
            if (!trigger) { return; }
            event.preventDefault();
            root.hidden = false;
            var details = root.querySelector('[data-cookie-details]');
            if (details) { details.open = true; }
            root.querySelector('[data-cookie-accept="selection"]').focus();
        });
    })();
</script>
