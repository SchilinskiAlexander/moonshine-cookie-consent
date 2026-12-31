# moonshine-cookie-consent

[English](README.md) | [Deutsch](README.de.md) | **Русский**

Согласие на cookie с Google Tag Manager и Consent Mode v2 для [MoonShine](https://getmoonshine.app) v5 (Laravel 13).

![moonshine-cookie-consent: Снимок экрана 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-cookie-consent/main/docs/images/cookie-consent-log.png)

## Возможности

- **Consent Mode v2 (Basic):** GTM загружается только после того, как посетитель разрешит хотя бы статистику или маркетинг, — до этого соединения с Google нет. При сохраненном согласии он загружается сразу, иначе — сразу после согласия в баннере. Значения Consent Mode (все, кроме необходимых, `denied`, затем обновление) все равно задаются, чтобы теги учитывали выбор по категориям.
- **Баннер** с равнозначными кнопками «Принять все» и «Только необходимые», а также настройками по категориям («Необходимые», «Предпочтения», «Статистика», «Маркетинг»).
- **Отзыв согласия** в любое время по ссылке «Настройки cookie». Файлы cookie отклоненных категорий (например, `_ga`, `_gcl_*`) удаляются.
- **Событие GTM** `cookie_consent_update` с выбором посетителя, например как триггер для тегов.
- **Подтверждение:** каждое согласие записывается в журнал с ID, выбором, версией, сокращенным IP и страницей (без параметров запроса) (админ-панель: Конфиденциальность → Согласия на cookie) и удаляется через 3 года.
- **Версии:** если увеличить `version`, согласие будет запрошено у всех посетителей заново.
- Проверка в Blade: `app(\SchilinskiAlexander\MoonShineCookieConsent\Support\ConsentState::class)->has('marketing')`.

## Установка

```bash
composer require schilinskialexander/moonshine-cookie-consent
php artisan migrate
```

`.env`:

```
GTM_ID=GTM-ABC1234
```

В макете:

```blade
<head>
    <meta charset="utf-8">
    @include('moonshine-cookie-consent::head')   {{-- как можно выше --}}
    …
</head>
<body>
    …
    @include('moonshine-cookie-consent::settings-link')   {{-- например, в подвале сайта --}}
    @include('moonshine-cookie-consent::banner')          {{-- перед </body> --}}
</body>
```

Любой элемент с `data-cookie-settings` открывает настройки. Tailwind-классы баннера подключаются через `@source '../../vendor/schilinskialexander/*/resources/views'` в `app.css`; после изменений пересоберите ассеты.

Чтобы старые записи журнала удалялись, нужно запускать `model:prune` по расписанию (`routes/console.php`):

```php
Schedule::command('model:prune')->daily();
```

### Google Tag Manager

В GTM задайте для каждого тега настройки согласия (например, Google Analytics: `analytics_storage`, Google Ads: `ad_storage`, `ad_user_data`, `ad_personalization`). Теги без встроенной проверки согласия запускайте только по триггеру `cookie_consent_update` с соответствующим условием.

## Настройка

```bash
php artisan vendor:publish --tag=moonshine-cookie-consent-config
php artisan vendor:publish --tag=moonshine-cookie-consent-lang
php artisan vendor:publish --tag=moonshine-cookie-consent-views
```

| Ключ | По умолчанию | Значение |
|---|---|---|
| `gtm_id` | `GTM_ID` | ID контейнера; пусто = без GTM |
| `cookie_name`, `lifetime_days` | `cookie_consent`, `365` | Файл cookie для сохранения выбора и срок его действия в днях |
| `version` | `1` | Увеличить = запросить согласие у всех заново |
| `wait_for_update` | `500` | Время ожидания тегов Google (мс) |
| `privacy_url`, `imprint_url` | `null` | Ссылки в баннере; `null` = правовые тексты из moonshine-legal-de |
| `categories` | 4 категории | Типы Consent Mode и удаляемые файлы cookie |
| `log_consents`, `log_retention_days` | `true`, `1095` | Журнал и срок хранения в днях |

## Разработка

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Связанные пакеты

Не зависит от других пакетов. Другие пакеты для MoonShine 5:

| Пакет | Назначение |
|---|---|
| [moonshine-legal-de](https://github.com/SchilinskiAlexander/moonshine-legal-de/blob/main/README.ru.md) | Юридические тексты для немецких сайтов и магазинов |
| [moonshine-contact](https://github.com/SchilinskiAlexander/moonshine-contact/blob/main/README.ru.md) | Контактная форма с защитой от спама и запросами в админ-панели |
| [moonshine-pages](https://github.com/SchilinskiAlexander/moonshine-pages/blob/main/README.ru.md) | Страницы с подстраницами, шаблонами и меню |

Все пакеты предназначены для MoonShine 5: [обзор на Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Поддержать проект

Если этот пакет экономит вам время, вы можете сказать спасибо через [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). Я коплю на парусный катамаран. ⛵

## Лицензия

MIT, см. [LICENSE](LICENSE).
