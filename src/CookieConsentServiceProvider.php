<?php

namespace SloukaPetr\CookieConsent;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Livewire\LivewireManager;
use SloukaPetr\CookieConsent\Console\PruneConsentLogs;
use SloukaPetr\CookieConsent\Http\Controllers\SettingsController;
use SloukaPetr\CookieConsent\Http\Controllers\StoreConsentController;
use SloukaPetr\CookieConsent\Http\Controllers\StylesheetController;
use SloukaPetr\CookieConsent\Http\Middleware\AttachConsentCookies;
use SloukaPetr\CookieConsent\Livewire\CookieConsentBanner;
use SloukaPetr\CookieConsent\Rendering\ConsentRenderer;
use SloukaPetr\CookieConsent\Services\ServiceCatalog;

class CookieConsentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom($this->packagePath('config/cookie-consent.php'), 'cookie-consent');

        $this->app->singleton(ServiceCatalog::class);
        $this->app->scoped(SiteResolver::class);
        $this->app->scoped(CategoryRegistry::class);
        $this->app->scoped(CookieConsentManager::class);
        $this->app->scoped(ConsentRenderer::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom($this->packagePath('resources/views'), 'cookie-consent');
        $this->loadTranslationsFrom($this->packagePath('resources/lang'), 'cookie-consent');
        $this->registerRoutes();
        $this->registerBlade();
        $this->registerConsentCookieException();
        $this->registerSchedule();

        if ($this->app->runningInConsole()) {
            $this->commands([PruneConsentLogs::class]);
        }

        $this->app->booted(function (): void {
            $kernel = $this->app->make(Kernel::class);

            if (method_exists($kernel, 'appendMiddlewareToGroup')) {
                $kernel->appendMiddlewareToGroup('web', AttachConsentCookies::class);
            }

            if (! class_exists(LivewireManager::class) || ! $this->app->bound(LivewireManager::class)) {
                return;
            }

            Livewire::component('cookie-consent', CookieConsentBanner::class);
        });

        $this->publishes([
            $this->packagePath('config/cookie-consent.php') => config_path('cookie-consent.php'),
        ], ['cookie-consent', 'cookie-consent-config']);

        $this->publishes([
            $this->packagePath('resources/views') => resource_path('views/vendor/cookie-consent'),
        ], ['cookie-consent', 'cookie-consent-views']);

        $this->publishes([
            $this->packagePath('resources/lang') => $this->app->langPath('vendor/cookie-consent'),
        ], ['cookie-consent', 'cookie-consent-lang']);

        $this->publishes([
            $this->packagePath('resources/css') => public_path('vendor/cookie-consent'),
            $this->packagePath('resources/js') => public_path('vendor/cookie-consent'),
        ], ['cookie-consent', 'cookie-consent-assets']);

        $this->publishes([
            $this->packagePath('database/migrations') => database_path('migrations'),
        ], ['cookie-consent', 'cookie-consent-migrations']);
    }

    private function registerRoutes(): void
    {
        $middleware = array_values(array_filter(
            (array) config('cookie-consent.route.middleware', ['web']),
            fn (mixed $name): bool => is_string($name) && $name !== '',
        ));
        $middleware[] = ValidateCsrfToken::class;

        Route::middleware($middleware)
            ->prefix((string) config('cookie-consent.route.prefix', ''))
            ->group(function (): void {
                Route::post('/cookie-consent', StoreConsentController::class)
                    ->middleware('throttle:30,1')
                    ->name('cookie-consent.store');

                Route::get('/cookie-consent', SettingsController::class)
                    ->name('cookie-consent.settings');

                Route::get('/cookie-consent.css', StylesheetController::class)
                    ->name('cookie-consent.css');
            });
    }

    private function registerBlade(): void
    {
        Blade::anonymousComponentPath($this->packagePath('resources/views/components'), 'cookie-consent');

        Blade::directive('cookieConsentHead', function (): string {
            return '<?php echo app(\\SloukaPetr\\CookieConsent\\Rendering\\ConsentRenderer::class)->head(); ?>';
        });

        Blade::directive('cookieConsentBanner', function (): string {
            return '<?php echo app(\\SloukaPetr\\CookieConsent\\Rendering\\ConsentRenderer::class)->banner(); ?>';
        });
    }

    private function registerConsentCookieException(): void
    {
        $this->app->resolving(EncryptCookies::class, function (EncryptCookies $middleware): void {
            $names = [(string) config('cookie-consent.cookie.name', 'cookie_consent')];

            foreach ((array) config('cookie-consent.sites', []) as $site) {
                $name = is_array($site) ? ($site['cookie']['name'] ?? null) : null;

                if (is_string($name) && $name !== '') {
                    $names[] = $name;
                }
            }

            foreach (array_unique($names) as $name) {
                $middleware->disableFor($name);
            }
        });
    }

    private function registerSchedule(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            if (config('cookie-consent.log.enabled')) {
                $schedule->command('cookie-consent:prune')->daily();
            }
        });
    }

    private function packagePath(string $path): string
    {
        return dirname(__DIR__).DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
    }
}
