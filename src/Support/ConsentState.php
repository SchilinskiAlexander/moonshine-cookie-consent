<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineCookieConsent\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Einwilligung des aktuellen Besuchers aus dem Cookie.
 *
 * In Blade z. B.: @if (app(ConsentState::class)->has('marketing')) … @endif
 */
final class ConsentState
{
    /** @var array<string, bool>|null */
    private ?array $choices;

    private ?string $consentId = null;

    public function __construct(Request $request)
    {
        $this->choices = $this->parse($request->cookie(self::cookieName()));
    }

    public static function cookieName(): string
    {
        return (string) config('moonshine-cookie-consent.cookie_name', 'cookie_consent');
    }

    public static function version(): int
    {
        return (int) config('moonshine-cookie-consent.version', 1);
    }

    /**
     * @return array<string, array{required?: bool, consent?: list<string>, cookies?: list<string>}>
     */
    public static function categories(): array
    {
        /** @var array<string, array{required?: bool, consent?: list<string>, cookies?: list<string>}> $categories */
        $categories = (array) config('moonshine-cookie-consent.categories', []);

        return $categories;
    }

    public static function isRequired(string $category): bool
    {
        return (bool) (self::categories()[$category]['required'] ?? false);
    }

    /**
     * Hat der Besucher bereits entschieden (in der aktuellen Version)?
     */
    public function decided(): bool
    {
        return $this->choices !== null;
    }

    public function has(string $category): bool
    {
        return self::isRequired($category) || ($this->choices[$category] ?? false);
    }

    /**
     * Mindestens eine nicht notwendige Kategorie erlaubt? Erst dann wird der GTM geladen.
     */
    public function hasOptionalConsent(): bool
    {
        foreach (array_keys(self::categories()) as $category) {
            if (! self::isRequired($category) && ($this->choices[$category] ?? false)) {
                return true;
            }
        }

        return false;
    }

    public function consentId(): ?string
    {
        return $this->consentId;
    }

    /**
     * @return array<string, bool>
     */
    public function choices(): array
    {
        $choices = [];

        foreach (array_keys(self::categories()) as $category) {
            $choices[$category] = $this->has($category);
        }

        return $choices;
    }

    /**
     * Consent-Mode-Werte vor jeder Entscheidung: alles abgelehnt außer Notwendigem.
     *
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return self::consentMode(array_map(
            static fn (string $category): bool => self::isRequired($category),
            array_combine(array_keys(self::categories()), array_keys(self::categories())),
        ));
    }

    /**
     * @param  array<string, bool>  $choices
     * @return array<string, string>
     */
    public static function consentMode(array $choices): array
    {
        $mode = [];

        foreach (self::categories() as $category => $definition) {
            $granted = self::isRequired($category) || ($choices[$category] ?? false);

            foreach ($definition['consent'] ?? [] as $type) {
                $mode[$type] = $granted ? 'granted' : 'denied';
            }
        }

        return $mode;
    }

    public static function privacyUrl(): ?string
    {
        return self::url('privacy_url', 'legal.privacy');
    }

    public static function imprintUrl(): ?string
    {
        return self::url('imprint_url', 'legal.imprint');
    }

    /**
     * Nur gültige Container-IDs ausgeben.
     */
    public static function gtmId(): ?string
    {
        $id = strtoupper(trim((string) config('moonshine-cookie-consent.gtm_id')));

        return preg_match('/^GTM-[A-Z0-9]{4,12}$/', $id) === 1 ? $id : null;
    }

    private static function url(string $key, string $route): ?string
    {
        $url = config("moonshine-cookie-consent.{$key}");

        if (is_string($url) && $url !== '') {
            return $url;
        }

        return Route::has($route) ? route($route) : null;
    }

    /**
     * @return array<string, bool>|null
     */
    private function parse(mixed $value): ?array
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $data = json_decode($value, true);

        if (! is_array($data) || ($data['v'] ?? null) !== self::version() || ! is_array($data['c'] ?? null)) {
            return null;
        }

        $this->consentId = is_string($data['id'] ?? null) ? $data['id'] : null;
        $choices = [];

        foreach (array_keys(self::categories()) as $category) {
            $choices[$category] = self::isRequired($category) || ($data['c'][$category] ?? false) === true;
        }

        return $choices;
    }
}
