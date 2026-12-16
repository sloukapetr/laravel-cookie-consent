<?php

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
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

it('prints a statistics event on the next page once and drops it without consent', function () {
    config()->set('cookie-consent.sites.example.services.google_analytics.id', 'G-TEST123');
    rememberEventConsent('custom', ['statistics' => true]);

    CookieConsent::event('sign_up', ['method' => 'form']);
    $first = Blade::render('@cookieConsentBanner');
    $second = Blade::render('@cookieConsentBanner');

    expect($first)->toContain('dataLayer.push(')
        ->and($first)->toContain('sign_up')
        ->and($second)->not->toContain('sign_up');

    app()->forgetScopedInstances();
    CookieConsent::clearResolvedInstance();
    app()->instance('request', Request::create('http://example.test/'));
    CookieConsent::event('sign_up', ['method' => 'form']);

    expect(Blade::render('@cookieConsentBanner'))->not->toContain('sign_up');
});

it('prints a google ads conversion only with marketing consent', function () {
    config()->set('cookie-consent.sites.example.services.google_ads', [
        'id' => 'AW-TEST123',
        'category' => 'marketing',
        'conversions' => ['purchase' => 'LABEL-TEST'],
    ]);
    rememberEventConsent('custom', ['marketing' => true]);
    CookieConsent::event('purchase', [
        'value' => 10,
        'currency' => 'EUR',
        'transaction_id' => 'order-1',
    ], 'marketing');

    $html = Blade::render('@cookieConsentBanner');

    expect($html)->toContain('gtag("event","conversion"')
        ->and($html)->toContain('AW-TEST123\/LABEL-TEST')
        ->and($html)->toContain('order-1');
});

it('sends sem events and hashes user data outside the track payload', function () {
    config()->set('cookie-consent.sites.example.services.sklik', [
        'sem_id' => 'SEM-TEST',
        'category' => 'marketing',
        'load' => 'after_consent',
        'events' => ['purchase' => 'purchase'],
    ]);
    rememberEventConsent('custom', ['marketing' => true]);
    CookieConsent::event('purchase', [
        'value' => 5,
        'em' => 'person@example.test',
    ], 'marketing');

    $html = Blade::render('@cookieConsentBanner');
    $track = strpos($html, 'SEM("track"');
    $user = strpos($html, 'SEM("updateUserData"');

    expect($user)->not->toBeFalse()
        ->and($track)->not->toBeFalse()
        ->and($user)->toBeLessThan($track)
        ->and(substr($html, $track))->not->toContain('person@example.test')
        ->and(substr($html, $user, $track - $user))->toContain('person@example.test');
});

it('puts the current consent in the json config used by track', function () {
    config()->set('cookie-consent.sites.example.services.google_analytics.id', 'G-TEST123');
    rememberEventConsent('custom', ['statistics' => true]);

    $html = Blade::render('@cookieConsentBanner');
    $script = file_get_contents(dirname(__DIR__, 2).'/resources/js/cookie-consent.js');

    expect($html)->toContain('"decision":"custom"')
        ->and($html)->toContain('"statistics":true')
        ->and($script)->toContain('track: track')
        ->and($script)->toContain('cookie-consent:updated')
        ->and($script)->toContain('CookieConsent');
});

it('posts the rendered banner to the form action url', function () {
    $this->app['url']->forceRootUrl('http://example.test');

    $html = Blade::render('@cookieConsentBanner');
    $script = file_get_contents(dirname(__DIR__, 2).'/resources/js/cookie-consent.js');

    expect($html)->toMatch('/<form\b[^>]*\saction="([^"]+)"/');

    preg_match('/<form\b[^>]*\saction="([^"]+)"/', $html, $matches);

    $action = html_entity_decode($matches[1], ENT_QUOTES);

    expect($action)->toBe(route('cookie-consent.store'))
        ->and($action)->toBe('http://example.test/cookie-consent')
        ->and($script)->toContain("form.getAttribute('action')")
        ->and($script)->not->toContain('form.action')
        ->and($script)->toContain("bar.hasAttribute('data-cookie-consent-booted')")
        ->and($script)->toContain("document.addEventListener('DOMContentLoaded', boot)")
        ->and($script)->toContain("document.addEventListener('livewire:navigated', boot)")
        ->and($script)->toContain('bar.hidden = false')
        ->and($script)->toContain('toggleSettings(true)')
        ->and($script)->toContain("window.addEventListener('cookie-consent:open-settings'")
        ->and($script)->toContain("document.addEventListener('cookie-consent:open-settings'");

    $this->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class]);

    $this->postJson($action, ['action' => 'accept_all'])
        ->assertOk()
        ->assertJsonPath('decision', 'all');
});

function rememberEventConsent(string $decision, array $selected = []): void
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
