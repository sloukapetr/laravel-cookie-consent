<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use SloukaPetr\CookieConsent\CategoryRegistry;
use SloukaPetr\CookieConsent\Consent;
use SloukaPetr\CookieConsent\Facades\CookieConsent;
use SloukaPetr\CookieConsent\Rendering\ConsentRenderer;
use SloukaPetr\CookieConsent\Services\BaseService;
use SloukaPetr\CookieConsent\SiteResolver;
use SloukaPetr\CookieConsent\UnknownServiceException;

beforeEach(function () {
    app()->instance('request', Request::create('http://example.test/'));
    app(SiteResolver::class)->forget();
});

it('disables a service with an empty id', function () {
    config()->set('cookie-consent.sites.example.services.google_analytics.id', '');

    expect(Blade::render('@cookieConsentHead'))->not->toContain('google_analytics');
});

it('loads tag manager after statistics or marketing consent, and analytics only after statistics', function () {
    config()->set('cookie-consent.sites.example.services', [
        'google_tag_manager' => ['id' => 'GTM-TEST123', 'load' => 'after_consent'],
        'google_analytics' => ['id' => 'G-TEST123', 'category' => 'statistics'],
    ]);

    rememberServiceConsent('custom', ['marketing' => true]);
    $marketing = Blade::render('@cookieConsentHead');

    rememberServiceConsent('custom', ['statistics' => true]);
    $statistics = Blade::render('@cookieConsentHead');

    expect($marketing)->toContain('GTM-TEST123')
        ->and($marketing)->not->toContain('G-TEST123')
        ->and($statistics)->toContain('GTM-TEST123')
        ->and($statistics)->toContain('G-TEST123');
});

it('registers a custom service and rejects an unknown one', function () {
    CookieConsent::extend('mine', function (array $config) {
        return new class($config) extends BaseService
        {
            public function __construct(array $config)
            {
                parent::__construct('mine', $config);
            }

            public function category(): ?string
            {
                return 'statistics';
            }

            public function headHtml(array $signals): string
            {
                return '<script data-cookie-consent="mine" data-category="statistics">window.mine=1</script>';
            }
        };
    });

    config()->set('cookie-consent.sites.example.services', [
        'mine' => ['id' => 'MINE-TEST', 'category' => 'statistics'],
    ]);
    rememberServiceConsent('custom', ['statistics' => true]);

    expect(Blade::render('@cookieConsentHead'))->toContain('data-cookie-consent="mine"');

    config()->set('cookie-consent.sites.example.services', [
        'missing' => ['id' => 'NOPE'],
    ]);
    app()->forgetScopedInstances();
    CookieConsent::clearResolvedInstance();
    app()->instance('request', Request::create('http://example.test/'));

    expect(fn () => app(ConsentRenderer::class)->head())
        ->toThrow(UnknownServiceException::class, 'Unknown cookie consent service [missing].');
});

it('warns once when tag manager and analytics are both enabled', function () {
    config()->set('cookie-consent.sites.example.services', [
        'google_tag_manager' => ['id' => 'GTM-TEST123'],
        'google_analytics' => ['id' => 'G-TEST123', 'category' => 'statistics'],
    ]);

    $messages = [];
    Log::listen(function ($log) use (&$messages): void {
        $messages[] = $log->message;
    });

    Blade::render('@cookieConsentHead');
    Blade::render('@cookieConsentHead');

    $warnings = array_values(array_filter(
        $messages,
        fn (string $message): bool => str_contains($message, 'counted twice'),
    ));

    expect($warnings)->toHaveCount(1);
});

it('lists service cookies in the json config', function () {
    config()->set('cookie-consent.sites.example.services', [
        'google_analytics' => ['id' => 'G-TEST123', 'category' => 'statistics'],
    ]);

    expect(Blade::render('@cookieConsentBanner'))->toContain('_ga');
});

function rememberServiceConsent(string $decision, array $selected = []): void
{
    $site = app(SiteResolver::class)->forHost('example.test');
    $consent = Consent::make($site, $decision, $selected, app(CategoryRegistry::class));
    $value = Crypt::encryptString((string) json_encode($consent->payload()));

    app()->forgetScopedInstances();
    CookieConsent::clearResolvedInstance();
    app()->instance('request', Request::create('http://example.test/', cookies: [
        'cookie_consent' => $value,
    ]));
}
