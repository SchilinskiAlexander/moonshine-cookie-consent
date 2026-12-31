# moonshine-cookie-consent

[English](README.md) | **Deutsch** | [Русский](README.ru.md)

Cookie-Einwilligung mit Google Tag Manager und Consent Mode v2 für [MoonShine](https://getmoonshine.app) v5 (Laravel 13).

![moonshine-cookie-consent: Bildschirmfoto 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-cookie-consent/main/docs/images/cookie-consent-log.png)

## Funktionen

- **Consent Mode v2 (Basic):** Der GTM wird erst geladen, wenn der Besucher mindestens Statistik oder Marketing erlaubt – vorher gibt es keine Verbindung zu Google. Bei gespeicherter Einwilligung lädt er sofort, sonst direkt nach der Zustimmung im Banner. Die Consent-Mode-Werte (alles außer Notwendigem `denied`, dann Update) werden trotzdem gesetzt, damit die Tags die Auswahl je Kategorie beachten.
- **Banner** mit gleichwertigen Buttons „Alle akzeptieren“ und „Nur notwendige“ sowie Einstellungen je Kategorie (Notwendig, Präferenzen, Statistik, Marketing).
- **Widerruf** jederzeit über den Link „Cookie-Einstellungen“. Cookies abgelehnter Kategorien (z. B. `_ga`, `_gcl_*`) werden gelöscht.
- **GTM-Event** `cookie_consent_update` mit der Auswahl, z. B. als Trigger für Tags.
- **Nachweis:** Jede Einwilligung wird mit ID, Auswahl, Version, gekürzter IP und Seite (ohne Query) protokolliert (Admin: Datenschutz → Cookie-Einwilligungen) und nach 3 Jahren gelöscht.
- **Versionierung:** Wird `version` erhöht, werden alle Besucher erneut gefragt.
- In Blade abfragbar: `app(\SchilinskiAlexander\MoonShineCookieConsent\Support\ConsentState::class)->has('marketing')`.

## Installation

```bash
composer require schilinskialexander/moonshine-cookie-consent
php artisan migrate
```

`.env`:

```
GTM_ID=GTM-ABC1234
```

Im Layout:

```blade
<head>
    <meta charset="utf-8">
    @include('moonshine-cookie-consent::head')   {{-- möglichst weit oben --}}
    …
</head>
<body>
    …
    @include('moonshine-cookie-consent::settings-link')   {{-- z. B. im Footer --}}
    @include('moonshine-cookie-consent::banner')          {{-- vor </body> --}}
</body>
```

Jedes Element mit `data-cookie-settings` öffnet die Einstellungen. Die Tailwind-Klassen des Banners werden über `@source '../../vendor/schilinskialexander/*/resources/views'` in `app.css` erfasst; nach Änderungen Assets neu bauen.

Für das Löschen alter Protokolleinträge muss `model:prune` geplant sein (`routes/console.php`):

```php
Schedule::command('model:prune')->daily();
```

### Google Tag Manager

Im GTM für jeden Tag die Einwilligungseinstellungen setzen (z. B. Google Analytics: `analytics_storage`, Google Ads: `ad_storage`, `ad_user_data`, `ad_personalization`). Tags ohne eingebaute Einwilligungsprüfung nur mit dem Trigger `cookie_consent_update` und passender Bedingung auslösen.

## Konfiguration

```bash
php artisan vendor:publish --tag=moonshine-cookie-consent-config
php artisan vendor:publish --tag=moonshine-cookie-consent-lang
php artisan vendor:publish --tag=moonshine-cookie-consent-views
```

| Schlüssel | Standard | Bedeutung |
|---|---|---|
| `gtm_id` | `GTM_ID` | Container-ID; leer = kein GTM |
| `cookie_name`, `lifetime_days` | `cookie_consent`, `365` | Cookie für die Auswahl |
| `version` | `1` | Erhöhen = alle erneut fragen |
| `wait_for_update` | `500` | Wartezeit der Google-Tags (ms) |
| `privacy_url`, `imprint_url` | `null` | Links im Banner; `null` = Rechtstexte aus moonshine-legal-de |
| `categories` | 4 Kategorien | Consent-Mode-Typen und zu löschende Cookies |
| `log_consents`, `log_retention_days` | `true`, `1095` | Protokoll und Aufbewahrung |

## Entwicklung

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Verwandte Pakete

Unabhängig von den anderen Paketen. Weitere Pakete für MoonShine 5:

| Paket | Zweck |
|---|---|
| [moonshine-legal-de](https://github.com/SchilinskiAlexander/moonshine-legal-de/blob/main/README.de.md) | Rechtstexte für deutsche Websites und Shops |
| [moonshine-contact](https://github.com/SchilinskiAlexander/moonshine-contact/blob/main/README.de.md) | Kontaktformular mit Spamschutz und Anfragen im Admin |
| [moonshine-pages](https://github.com/SchilinskiAlexander/moonshine-pages/blob/main/README.de.md) | Inhaltsseiten mit Unterseiten, Vorlagen und Menü |

Alle Pakete sind für MoonShine 5: [Übersicht auf Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Unterstützen

Wenn dir dieses Paket Zeit spart, kannst du dich über [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander) bedanken. Ich spare auf einen Segelkatamaran. ⛵

## Lizenz

MIT, siehe [LICENSE](LICENSE).
