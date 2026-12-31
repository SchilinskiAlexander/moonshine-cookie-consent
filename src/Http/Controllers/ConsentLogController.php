<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineCookieConsent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use SchilinskiAlexander\MoonShineCookieConsent\Models\ConsentLog;
use SchilinskiAlexander\MoonShineCookieConsent\Support\ConsentState;

/**
 * Speichert eine Einwilligung als Nachweis (vom Banner per fetch aufgerufen).
 */
final class ConsentLogController
{
    public function __invoke(Request $request): Response
    {
        $categories = array_keys(ConsentState::categories());

        $data = $request->validate([
            'id' => ['required', 'uuid'],
            'version' => ['required', 'integer'],
            'choices' => ['required', 'array'],
            'choices.*' => ['boolean'],
            'url' => ['nullable', 'string', 'max:2000'],
        ]);

        if (config('moonshine-cookie-consent.log_consents', true)) {
            $choices = [];

            foreach ($categories as $category) {
                $choices[$category] = ConsentState::isRequired($category) || (bool) ($data['choices'][$category] ?? false);
            }

            ConsentLog::query()->create([
                'consent_id' => $data['id'],
                'choices' => $choices,
                'version' => (int) $data['version'],
                'ip_anonymized' => ConsentLog::anonymizeIp($request->ip()),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
                // Nur Pfad ohne Query (keine personenbezogenen Parameter).
                'url' => Str::limit((string) parse_url((string) ($data['url'] ?? ''), PHP_URL_PATH), 250, ''),
            ]);
        }

        return response()->noContent();
    }
}
