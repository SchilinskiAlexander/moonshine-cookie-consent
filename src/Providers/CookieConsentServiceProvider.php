<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineCookieConsent\Providers;

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\ServiceProvider;
use MoonShine\Contracts\Core\DependencyInjection\CoreContract;
use MoonShine\Laravel\DependencyInjection\MoonShineConfigurator;
use SchilinskiAlexander\MoonShineCookieConsent\MoonShine\ConsentLogResource;
use SchilinskiAlexander\MoonShineCookieConsent\Support\ConsentState;

final class CookieConsentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/moonshine-cookie-consent.php', 'moonshine-cookie-consent');

        $this->app->scoped(ConsentState::class);
    }

    /**
     * @param  CoreContract<MoonShineConfigurator>  $core
     */
    public function boot(CoreContract $core): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'moonshine-cookie-consent');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'moonshine-cookie-consent');
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');

        // Das Cookie wird im Browser per JS gesetzt und muss lesbar bleiben.
        EncryptCookies::except(ConsentState::cookieName());

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/moonshine-cookie-consent.php' => config_path('moonshine-cookie-consent.php'),
            ], 'moonshine-cookie-consent-config');

            $this->publishes([
                __DIR__.'/../../lang' => $this->app->langPath('vendor/moonshine-cookie-consent'),
            ], 'moonshine-cookie-consent-lang');

            $this->publishes([
                __DIR__.'/../../resources/views' => resource_path('views/vendor/moonshine-cookie-consent'),
            ], 'moonshine-cookie-consent-views');
        }

        $core->resources([
            ConsentLogResource::class,
        ]);
    }
}
