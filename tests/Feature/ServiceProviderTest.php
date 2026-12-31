<?php

declare(strict_types=1);

it('lädt die Paket-Konfiguration', function (): void {
    expect(config('moonshine-cookie-consent'))->toBeArray();
});

it('lädt die deutschen Übersetzungen', function (): void {
    expect(__('moonshine-cookie-consent::messages.title'))->toBe('Cookie-Einwilligung');
});
