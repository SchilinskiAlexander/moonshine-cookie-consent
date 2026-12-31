<?php

declare(strict_types=1);

return [
    'title' => 'Cookies and privacy',
    'text' => 'We use cookies and similar technologies. Necessary cookies are required to run the site, e.g. for the cart and login. With your consent we also use statistics and marketing services loaded via Google Tag Manager. Data may be transferred to the USA. You can change or withdraw your choice at any time via “Cookie settings”.',
    'settings' => 'Settings',
    'settings_link' => 'Cookie settings',
    'always_active' => 'always active',
    'accept_all' => 'Accept all',
    'reject' => 'Necessary only',
    'save_selection' => 'Save selection',
    'privacy' => 'Privacy',
    'imprint' => 'Imprint',
    'categories' => [
        'necessary' => [
            'label' => 'Necessary',
            'description' => 'Session, cart, login, security and storing your cookie choice.',
        ],
        'preferences' => [
            'label' => 'Preferences',
            'description' => 'Remembering settings and embedded content that make the site more convenient.',
        ],
        'statistics' => [
            'label' => 'Statistics',
            'description' => 'Anonymised usage analysis, e.g. with Google Analytics, to improve the site.',
        ],
        'marketing' => [
            'label' => 'Marketing',
            'description' => 'Ad measurement and personalised ads, e.g. Google Ads.',
        ],
    ],
    'admin' => [
        'menu' => 'Privacy',
        'title' => 'Cookie consents',
        'consent_id' => 'Consent ID',
        'granted' => 'Granted',
        'version' => 'Version',
        'ip' => 'IP (truncated)',
        'user_agent' => 'Browser',
        'url' => 'Page',
        'created_at' => 'Time',
    ],
];
