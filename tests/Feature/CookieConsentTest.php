<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use SchilinskiAlexander\MoonShineCookieConsent\Models\ConsentLog;
use SchilinskiAlexander\MoonShineCookieConsent\Support\ConsentState;

beforeEach(function (): void {
    Route::middleware('web')->get('test-seite', static fn (): string => view('moonshine-cookie-consent::head')->render()
        .view('moonshine-cookie-consent::banner')->render()
        .view('moonshine-cookie-consent::settings-link')->render());
});

function consentCookie(array $choices, int $version = 1): string
{
    return json_encode(['v' => $version, 'id' => '9b2f6a52-4a55-4d1c-9a61-0d1f7c1b2c3d', 'c' => $choices, 't' => time()], JSON_THROW_ON_ERROR);
}

it('setzt vor der Entscheidung alles außer Notwendigem auf denied und zeigt den Banner', function (): void {
    $html = $this->get('/test-seite')->assertOk()->getContent();

    expect($html)
        ->toContain("gtag('consent', 'default'")
        ->toContain('"analytics_storage":"denied"')
        ->toContain('"ad_user_data":"denied"')
        ->toContain('"security_storage":"granted"')
        ->toContain('"wait_for_update":500')
        ->not->toContain("gtag('consent', 'update', {")
        ->toContain('id="cookie-consent"')
        ->not->toMatch('/id="cookie-consent"[^>]*\shidden/')
        ->toContain('Alle akzeptieren')
        ->toContain('Nur notwendige')
        ->toContain('data-cookie-settings');
});

it('übernimmt eine gespeicherte Auswahl serverseitig und blendet den Banner aus', function (): void {
    $html = $this->withUnencryptedCookie('cookie_consent', consentCookie(['statistics' => true, 'marketing' => false]))
        ->get('/test-seite')
        ->getContent();

    expect($html)
        ->toContain("gtag('consent', 'update', {")
        ->toContain('"analytics_storage":"granted"')
        ->toMatch("/gtag\\('consent', 'update', \\{[^}]*\"ad_storage\":\"denied\"/")
        ->toMatch('/id="cookie-consent"[^>]*\shidden/');
});

it('fragt nach einer neuen Version erneut', function (): void {
    config(['moonshine-cookie-consent.version' => 2]);

    $html = $this->withUnencryptedCookie('cookie_consent', consentCookie(['statistics' => true], 1))
        ->get('/test-seite')
        ->getContent();

    expect($html)->not->toContain("gtag('consent', 'update', {")
        ->and($html)->not->toMatch('/id="cookie-consent"[^>]*\shidden/');
});

it('liest Einwilligungen für Blade-Bedingungen', function (): void {
    $this->withUnencryptedCookie('cookie_consent', consentCookie(['marketing' => true]));
    Route::middleware('web')->get('test-state', static function (ConsentState $state): array {
        return ['marketing' => $state->has('marketing'), 'statistics' => $state->has('statistics'), 'necessary' => $state->has('necessary')];
    });

    $this->get('/test-state')->assertExactJson(['marketing' => true, 'statistics' => false, 'necessary' => true]);
});

it('bindet GTM nur mit gültiger Container-ID ein', function (): void {
    config(['moonshine-cookie-consent.gtm_id' => 'GTM-ABC1234']);
    expect($this->get('/test-seite')->getContent())->toContain('googletagmanager.com/gtm.js')->toContain('"GTM-ABC1234"');

    config(['moonshine-cookie-consent.gtm_id' => "GTM-1');alert(1);//"]);
    expect($this->get('/test-seite')->getContent())->not->toContain('googletagmanager.com/gtm.js');

    config(['moonshine-cookie-consent.gtm_id' => null]);
    expect($this->get('/test-seite')->getContent())->not->toContain('googletagmanager.com/gtm.js');
});

// Eigenständige Zeile im Head (der Banner enthält den Aufruf nur innerhalb einer Bedingung).
// Ein Request je Test: ConsentState wird je Request (Singleton) einmal aus dem Cookie gelesen.
const GTM_CALL = '/^\s*window\.cookieConsentLoadGtm\(\);\s*$/m';

it('lädt den GTM ohne Entscheidung nicht, der Banner lädt ihn nach Zustimmung', function (): void {
    config(['moonshine-cookie-consent.gtm_id' => 'GTM-ABC1234']);

    expect($this->get('/test-seite')->getContent())
        ->toContain('window.cookieConsentLoadGtm = function')
        ->toContain("typeof window.cookieConsentLoadGtm === 'function'")
        ->not->toMatch(GTM_CALL);
});

it('lädt den GTM nicht, wenn nur notwendige Cookies erlaubt sind', function (): void {
    config(['moonshine-cookie-consent.gtm_id' => 'GTM-ABC1234']);

    expect($this->withUnencryptedCookie('cookie_consent', consentCookie(['statistics' => false, 'marketing' => false]))
        ->get('/test-seite')->getContent())->not->toMatch(GTM_CALL);
});

it('lädt den GTM sofort bei gespeicherter Einwilligung in Statistik', function (): void {
    config(['moonshine-cookie-consent.gtm_id' => 'GTM-ABC1234']);

    expect($this->withUnencryptedCookie('cookie_consent', consentCookie(['statistics' => true, 'marketing' => false]))
        ->get('/test-seite')->getContent())->toMatch(GTM_CALL);
});

it('protokolliert Einwilligungen mit gekürzter IP und ohne Query', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.42'])
        ->postJson(route('cookie-consent.store'), [
            'id' => '9b2f6a52-4a55-4d1c-9a61-0d1f7c1b2c3d',
            'version' => 1,
            'choices' => ['necessary' => false, 'statistics' => true, 'marketing' => false],
            'url' => 'https://demo-shop.test/kasse?email=geheim@example.com',
        ])
        ->assertNoContent();

    $log = ConsentLog::query()->sole();

    expect($log->ip_anonymized)->toBe('203.0.113.0')
        ->and($log->choices)->toBe(['necessary' => true, 'preferences' => false, 'statistics' => true, 'marketing' => false])
        ->and($log->url)->toBe('/kasse')
        ->and($log->grantedList())->toBe('necessary, statistics');
});

it('lehnt ungültige Protokolleinträge ab', function (): void {
    $this->postJson(route('cookie-consent.store'), ['id' => 'keine-uuid', 'version' => 1, 'choices' => ['statistics' => 'vielleicht']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['id', 'choices.statistics']);

    expect(ConsentLog::query()->count())->toBe(0);
});

it('kürzt IPv6-Adressen auf /48', function (): void {
    expect(ConsentLog::anonymizeIp('2001:db8:85a3:8d3:1319:8a2e:370:7344'))->toBe('2001:db8:85a3::')
        ->and(ConsentLog::anonymizeIp('kaputt'))->toBeNull();
});

it('löscht alte Protokolleinträge beim Prunen', function (): void {
    ConsentLog::query()->create(['consent_id' => '9b2f6a52-4a55-4d1c-9a61-0d1f7c1b2c3d', 'choices' => [], 'version' => 1, 'created_at' => now()->subDays(1200)]);
    ConsentLog::query()->create(['consent_id' => '9b2f6a52-4a55-4d1c-9a61-0d1f7c1b2c3e', 'choices' => [], 'version' => 1]);

    $this->artisan('model:prune', ['--model' => [ConsentLog::class]])->assertSuccessful();

    expect(ConsentLog::query()->count())->toBe(1);
});
