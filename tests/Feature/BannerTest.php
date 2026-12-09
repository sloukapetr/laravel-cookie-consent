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
    config()->set('cookie-consent.sites.example.services', [
        'google_analytics' => ['id' => 'G-TEST123', 'category' => 'statistics'],
        'google_ads' => ['id' => 'AW-TEST123', 'category' => 'marketing'],
    ]);
    config()->set('cookie-consent.sites.example.policy', [
        'cs' => 'https://example.test/cs/cookies',
        'en' => 'https://example.test/en/cookies',
    ]);
});

it('renders a bar with equal actions and nothing pre-checked', function () {
    $html = Blade::render('@cookieConsentBanner');

    expect($html)->toContain('role="region"')
        ->and($html)->not->toContain('aria-modal')
        ->and($html)->toContain('class="cookie-consent__choice" name="action" value="reject_all"')
        ->and($html)->toContain('class="cookie-consent__choice" name="action" value="accept_all"')
        ->and($html)->toMatch('/id="cookie-consent-necessary"[^>]*checked/')
        ->and($html)->toMatch('/id="cookie-consent-necessary"[^>]*disabled/')
        ->and($html)->not->toMatch('/id="cookie-consent-statistics"[^>]*checked/')
        ->and($html)->not->toMatch('/id="cookie-consent-marketing"[^>]*checked/');
});

it('checks the saved custom choice when settings are opened again', function () {
    $value = bannerConsent('custom', ['statistics' => true]);

    $html = $this->withUnencryptedCookie('cookie_consent', $value)
        ->get('http://example.test/cookie-consent')
        ->assertOk()
        ->getContent();

    expect($html)->toContain('role="region"')
        ->and($html)->toMatch('/id="cookie-consent-statistics"[^>]*checked/')
        ->and($html)->not->toMatch('/id="cookie-consent-marketing"[^>]*checked/');
});

it('uses the policy url for the current locale', function () {
    app()->setLocale('cs');

    expect(Blade::render('@cookieConsentBanner'))->toContain('https://example.test/cs/cookies');
});

it('hides the bar when the consent is still valid', function () {
    rememberConsent(bannerConsent('all'));

    expect(Blade::render('@cookieConsentBanner'))->not->toContain('role="region"');
});

it('renders nothing when no site matches the host', function () {
    config()->set('cookie-consent.sites', []);
    app()->forgetScopedInstances();
    CookieConsent::clearResolvedInstance();
    app()->instance('request', Request::create('http://unknown.test/'));

    expect(trim(Blade::render('@cookieConsentBanner')))->toBe('')
        ->and(trim(Blade::render('@cookieConsentHead')))->toBe('');
});

it('renders a settings link to the form', function () {
    expect(Blade::render('<x-cookie-consent::settings-link />'))
        ->toContain('data-cookie-consent-open')
        ->and(Blade::render('<x-cookie-consent::settings-link />'))
        ->toContain('/cookie-consent');
});

function bannerConsent(string $decision, array $selected = []): string
{
    $site = app(SiteResolver::class)->forHost('example.test');
    $consent = Consent::make($site, $decision, $selected, app(CategoryRegistry::class));

    return Crypt::encryptString((string) json_encode($consent->payload()));
}

function rememberConsent(string $value): void
{
    app()->forgetScopedInstances();
    CookieConsent::clearResolvedInstance();
    app()->instance('request', Request::create('http://example.test/', cookies: [
        'cookie_consent' => $value,
    ]));
}
