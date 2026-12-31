<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineCookieConsent\MoonShine;

use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineCookieConsent\Models\ConsentLog;

/**
 * Nachweis der Cookie-Einwilligungen (nur ansehen).
 *
 * @extends ModelResource<ConsentLog>
 */
#[Icon('shield-check')]
#[Group('moonshine-cookie-consent::consent.admin.menu', 'shield-check', translatable: true)]
#[Order(80)]
class ConsentLogResource extends ModelResource
{
    protected string $model = ConsentLog::class;

    protected bool $detailInModal = true;

    protected string $column = 'consent_id';

    public function getTitle(): string
    {
        return self::label('title');
    }

    public static function label(string $key): string
    {
        return (string) __("moonshine-cookie-consent::consent.admin.{$key}");
    }

    protected function activeActions(): ListOf
    {
        return new ListOf(Action::class, [Action::VIEW]);
    }

    protected function indexFields(): iterable
    {
        return [
            Date::make(self::label('created_at'), 'created_at')->format('d.m.Y H:i:s')->sortable(),
            Text::make(self::label('consent_id'), 'consent_id'),
            Text::make(self::label('granted'), 'choices', static fn (ConsentLog $log): string => $log->grantedList()),
            Number::make(self::label('version'), 'version'),
            Text::make(self::label('ip'), 'ip_anonymized'),
        ];
    }

    protected function detailFields(): iterable
    {
        return [
            ...$this->indexFields(),
            Text::make(self::label('url'), 'url'),
            Text::make(self::label('user_agent'), 'user_agent'),
        ];
    }

    protected function search(): array
    {
        return ['consent_id', 'ip_anonymized'];
    }
}
