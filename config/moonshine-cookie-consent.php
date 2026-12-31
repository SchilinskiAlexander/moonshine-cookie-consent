<?php

declare(strict_types=1);

return [
    /*
    | Google Tag Manager Container-ID (z. B. GTM-ABC1234). Leer = kein GTM.
    | Tags im GTM müssen die Einwilligung über Consent Mode v2 beachten
    | (integrierte Einwilligungsprüfung bzw. Trigger „cookie_consent_update“).
    */
    'gtm_id' => env('GTM_ID'),

    /*
    | Cookie, in dem die Auswahl gespeichert wird (unverschlüsselt, da per JS gesetzt).
    */
    'cookie_name' => 'cookie_consent',
    'lifetime_days' => 365,

    /*
    | Version der Einwilligung. Erhöhen, wenn neue Dienste hinzukommen:
    | Besucher werden dann erneut gefragt.
    */
    'version' => 1,

    /*
    | Wartezeit (ms), die Google-Tags auf eine Aktualisierung der Einwilligung warten.
    */
    'wait_for_update' => 500,

    /*
    | Links im Banner. null = Rechtstexte aus moonshine-legal-de (falls installiert).
    */
    'privacy_url' => null,
    'imprint_url' => null,

    /*
    | Kategorien: Consent-Mode-Typen und Cookies, die beim Widerruf gelöscht
    | werden (* als Platzhalter). „necessary“ ist immer erlaubt.
    */
    'categories' => [
        'necessary' => [
            'required' => true,
            'consent' => ['security_storage'],
            'cookies' => [],
        ],
        'preferences' => [
            'consent' => ['functionality_storage', 'personalization_storage'],
            'cookies' => [],
        ],
        'statistics' => [
            'consent' => ['analytics_storage'],
            'cookies' => ['_ga', '_ga_*', '_gid', '_gat*'],
        ],
        'marketing' => [
            'consent' => ['ad_storage', 'ad_user_data', 'ad_personalization'],
            'cookies' => ['_gcl_*', '_fbp', '_fbc'],
        ],
    ],

    /*
    | Einwilligungen als Nachweis protokollieren (IP gekürzt) und nach
    | so vielen Tagen löschen (php artisan model:prune).
    */
    'log_consents' => true,
    'log_retention_days' => 1095,
];
