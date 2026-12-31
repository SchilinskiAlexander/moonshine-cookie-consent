<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineCookieConsent\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Protokollierte Einwilligung.
 *
 * @property int $id
 * @property string $consent_id
 * @property array<string, bool> $choices
 * @property int $version
 * @property string|null $ip_anonymized
 * @property string|null $user_agent
 * @property string|null $url
 * @property Carbon $created_at
 */
class ConsentLog extends Model
{
    use MassPrunable;

    public const null UPDATED_AT = null;

    protected $table = 'cookie_consents';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'choices' => 'array',
            'version' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays((int) config('moonshine-cookie-consent.log_retention_days', 1095)));
    }

    /**
     * IPv4: letztes Oktett, IPv6: alles nach /48 auf 0 setzen.
     */
    public static function anonymizeIp(?string $ip): ?string
    {
        if ($ip === null || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        $packed = (string) inet_pton($ip);
        $mask = strlen($packed) === 4
            ? "\xff\xff\xff\x00"
            : str_repeat("\xff", 6).str_repeat("\x00", 10);

        return (string) inet_ntop($packed & $mask);
    }

    /**
     * Erteilte Kategorien als Text, z. B. für die Admin-Liste.
     */
    public function grantedList(): string
    {
        return implode(', ', array_keys(array_filter($this->choices)));
    }
}
