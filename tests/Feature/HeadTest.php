<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Crypt;
use SloukaPetr\CookieConsent\CategoryRegistry;
use SloukaPetr\CookieConsent\Consent;
use SloukaPetr\CookieConsent\Facades\CookieConsent;
use SloukaPetr\CookieConsent\SiteResolver;

beforeEach(function () {
    app()->instance('request', Request::create('http://example.test/'));
    app(SiteResolver::class)->forget();
});

it('prints the consent default before any service and skips services until consent', function () {
    config()->set('cookie-consent.sites.example.services.google_analytics.id', 'G-TEST123');

    $html = Blade::render('@cookieConsentHead');
    $default = strpos($html, "gtag('consent','default'");
    $service = strpos($html, 'G-TEST123');

    expect($default)->not->toBeFalse()
        ->and($html)->toContain('"ad_storage":"denied"')
        ->and($html)->toContain('"security_storage":"granted"')
        ->and($html)->toContain('"wait_for_update":500')
        ->and($service)->toBeFalse()
        ->and($html)->not->toContain("gtag('set'");
});

it('updates analytics and prints the statistics script after that consent', function () {
    config()->set('cookie-consent.sites.example.services.google_analytics.id', 'G-TEST123');
    rememberHeadConsent('custom', ['statistics' => true]);

    $html = Blade::render('@cookieConsentHead');

    expect(strpos($html, "gtag('consent','default'"))->toBeLessThan(strpos($html, 'G-TEST123'))
        ->and($html)->toContain("gtag('consent','update'")
        ->and($html)->toContain('"analytics_storage":"granted"')
        ->and($html)->toContain('data-cookie-consent="google_analytics"')
        ->and($html)->toContain('data-category="statistics"');
});

it('loads tag manager immediately while consent stays denied', function () {
    config()->set('cookie-consent.sites.example.services.google_tag_manager', [
        'id' => 'GTM-TEST123',
        'load' => 'immediate',
    ]);

    $html = Blade::render('@cookieConsentHead');

    expect($html)->toContain('GTM-TEST123')
        ->and($html)->toContain('https://www.googletagmanager.com/gtm.js')
        ->and($html)->toContain('"ad_storage":"denied"')
        ->and($html)->not->toContain("gtag('consent','update'");
});

it('adds the nonce and data-navigate-once to every head script', function () {
    config()->set('cookie-consent.csp_nonce', 'test-nonce');
    config()->set('cookie-consent.sites.example.services.google_analytics.id', 'G-TEST123');
    rememberHeadConsent('all');

    $html = Blade::render('@cookieConsentHead');

    preg_match_all('/<script\b([^>]*)>/', $html, $tags);

    expect($tags[0])->not->toBeEmpty();

    foreach ($tags[1] as $attributes) {
        expect($attributes)->toContain('data-navigate-once')
            ->and($attributes)->toContain('nonce="test-nonce"');
    }
});

it('prints ads_data_redaction and url_passthrough only when the site enables them', function () {
    config()->set('cookie-consent.sites.example.ads_data_redaction', true);
    app()->forgetScopedInstances();
    CookieConsent::clearResolvedInstance();

    $html = Blade::render('@cookieConsentHead');

    expect($html)->toContain("gtag('set','ads_data_redaction',true)")
        ->and($html)->not->toContain('url_passthrough')
        ->and(strpos($html, "gtag('consent','default'"))->toBeLessThan(strpos($html, "gtag('set','ads_data_redaction',true)"));
});

it('renders an empty head when no site matches', function () {
    config()->set('cookie-consent.sites', []);
    app()->forgetScopedInstances();
    CookieConsent::clearResolvedInstance();
    app()->instance('request', Request::create('http://unknown.test/'));

    expect(trim(Blade::render('@cookieConsentHead')))->toBe('');
});

function rememberHeadConsent(string $decision, array $selected = []): void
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
