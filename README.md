# moonshine-cookie-consent

**English** | [Deutsch](README.de.md) | [Русский](README.ru.md)

Cookie consent with Google Tag Manager and Consent Mode v2 for [MoonShine](https://getmoonshine.app) v5 (Laravel 13).

![moonshine-cookie-consent: Screenshot 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-cookie-consent/main/docs/images/cookie-consent-log.png)

## Features

- **Consent Mode v2 (Basic):** GTM is only loaded once the visitor allows at least statistics or marketing – before that there is no connection to Google. With stored consent it loads immediately, otherwise right after consent is given in the banner. The Consent Mode values (everything except necessary `denied`, then update) are still set so that the tags respect the selection per category.
- **Banner** with equally weighted buttons “Accept all” and “Necessary only” as well as settings per category (Necessary, Preferences, Statistics, Marketing).
- **Withdrawal** at any time via the “Cookie settings” link. Cookies of rejected categories (e.g. `_ga`, `_gcl_*`) are deleted.
- **GTM event** `cookie_consent_update` with the selection, e.g. as a trigger for tags.
- **Proof:** Every consent is logged with ID, selection, version, truncated IP and page (without query) (admin: Privacy → Cookie consents) and deleted after 3 years.
- **Versioning:** If `version` is increased, all visitors are asked again.
- Can be queried in Blade: `app(\SchilinskiAlexander\MoonShineCookieConsent\Support\ConsentState::class)->has('marketing')`.

## Installation

```bash
composer require schilinskialexander/moonshine-cookie-consent
php artisan migrate
```

`.env`:

```
GTM_ID=GTM-ABC1234
```

In the layout:

```blade
<head>
    <meta charset="utf-8">
    @include('moonshine-cookie-consent::head')   {{-- as high up as possible --}}
    …
</head>
<body>
    …
    @include('moonshine-cookie-consent::settings-link')   {{-- e.g. in the footer --}}
    @include('moonshine-cookie-consent::banner')          {{-- before </body> --}}
</body>
```

Every element with `data-cookie-settings` opens the settings. The banner's Tailwind classes are picked up via `@source '../../vendor/schilinskialexander/*/resources/views'` in `app.css`; rebuild the assets after changes.

To delete old log entries, `model:prune` must be scheduled (`routes/console.php`):

```php
Schedule::command('model:prune')->daily();
```

### Google Tag Manager

In GTM, set the consent settings for every tag (e.g. Google Analytics: `analytics_storage`, Google Ads: `ad_storage`, `ad_user_data`, `ad_personalization`). Fire tags without built-in consent checks only with the trigger `cookie_consent_update` and a matching condition.

## Configuration

```bash
php artisan vendor:publish --tag=moonshine-cookie-consent-config
php artisan vendor:publish --tag=moonshine-cookie-consent-lang
php artisan vendor:publish --tag=moonshine-cookie-consent-views
```

| Key | Default | Meaning |
|---|---|---|
| `gtm_id` | `GTM_ID` | Container ID; empty = no GTM |
| `cookie_name`, `lifetime_days` | `cookie_consent`, `365` | Cookie for the selection |
| `version` | `1` | Increase = ask everyone again |
| `wait_for_update` | `500` | Waiting time of the Google tags (ms) |
| `privacy_url`, `imprint_url` | `null` | Links in the banner; `null` = legal texts from moonshine-legal-de |
| `categories` | 4 categories | Consent Mode types and cookies to delete |
| `log_consents`, `log_retention_days` | `true`, `1095` | Log and retention |

## Development

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Related packages

Independent of the other packages. More packages for MoonShine 5:

| Package | Purpose |
|---|---|
| [moonshine-legal-de](https://github.com/SchilinskiAlexander/moonshine-legal-de) | Legal texts for German websites and shops, with checkout consents and withdrawal waiver for digital content |
| [moonshine-contact](https://github.com/SchilinskiAlexander/moonshine-contact) | Contact form with spam protection, mail delivery and submissions in the MoonShine admin |
| [moonshine-pages](https://github.com/SchilinskiAlexander/moonshine-pages) | Content pages with subpages, templates, home page and menu for MoonShine |

All packages target MoonShine 5: [overview on Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Support

If this package saves you time, you can say thank you via [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). I am saving up for a sailing catamaran. ⛵

## License

MIT, see [LICENSE](LICENSE).
