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

it('revokes meta consent before init and grants it with marketing', function () {
    config()->set('cookie-consent.sites.example.services.meta_pixel', [
        'id' => 'PIXEL-TEST',
        'category' => 'marketing',
    ]);
    rememberMarketingConsent('custom', ['marketing' => true]);

    $html = Blade::render('@cookieConsentHead');
    $revoke = strpos($html, 'fbq("consent","revoke")');
    $init = strpos($html, 'fbq("init"');

    expect($revoke)->not->toBeFalse()
        ->and($init)->not->toBeFalse()
        ->and($revoke)->toBeLessThan($init)
        ->and($html)->toContain('fbq("consent","grant")');
});

it('loads sklik after marketing consent and can load it earlier with consent denied', function () {
    config()->set('cookie-consent.sites.example.services.sklik', [
        'sem_id' => 'SEM-TEST',
        'category' => 'marketing',
        'load' => 'after_consent',
    ]);

    expect(Blade::render('@cookieConsentHead'))->not->toContain('sul.js');

    rememberMarketingConsent('custom', ['marketing' => true]);
    $granted = Blade::render('@cookieConsentHead');

    $banner = Blade::render('@cookieConsentBanner');

    expect($granted)->toContain('https://l.seznam.cz/sul.js?id=SEM-TEST')
        ->and($banner)->toContain('https://o-seznam.cz/pravni-informace/ochrana-udaju/')
        ->and($banner)->not->toContain('https://o-seznam.cz/napoveda/ochrana-udaju/')
        ->and($granted)->toContain('SEM("updateConsent"')
        ->and($granted)->toContain('"ad_storage":"granted"')
        ->and($granted)->toContain('SEM("track","PageView")')
        ->and($granted)->not->toContain('rc.js')
        ->and($granted)->not->toContain('conversionHit');

    config()->set('cookie-consent.sites.example.services.sklik.load', 'always');
    app()->forgetScopedInstances();
    CookieConsent::clearResolvedInstance();
    app()->instance('request', Request::create('http://example.test/'));

    $denied = Blade::render('@cookieConsentHead');

    expect($denied)->toContain('https://l.seznam.cz/sul.js?id=SEM-TEST')
        ->and($denied)->toContain('SEM("updateConsent"')
        ->and($denied)->toContain('"ad_storage":"denied"');
});

it('returns meta revoke and sem consent denial when marketing is revoked', function () {
    $this->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class]);
    config()->set('cookie-consent.sites.example.services', [
        'meta_pixel' => ['id' => 'PIXEL-TEST', 'category' => 'marketing'],
        'sklik' => ['sem_id' => 'SEM-TEST', 'category' => 'marketing', 'load' => 'after_consent'],
        'google_ads' => ['id' => 'AW-TEST123', 'category' => 'marketing'],
    ]);
    $value = marketingCookie('all');

    $response = $this->withCredentials()
        ->withUnencryptedCookie('cookie_consent', $value)
        ->postJson('http://example.test/cookie-consent', ['action' => 'reject_all']);

    $revoke = json_encode($response->json('revoke'));

    expect($response->json('scripts'))->toBe([])
        ->and($revoke)->toContain('fbq(\"consent\",\"revoke\")')
        ->and($revoke)->toContain('SEM(\"updateConsent\"')
        ->and($revoke)->toContain('denied');

    config()->set('cookie-consent.sites.example.services.sklik.load', 'always');
    app()->forgetScopedInstances();
    CookieConsent::clearResolvedInstance();

    $always = $this->withCredentials()
        ->withUnencryptedCookie('cookie_consent', marketingCookie('all'))
        ->postJson('http://example.test/cookie-consent', ['action' => 'reject_all']);

    expect(json_encode($always->json('revoke')))->toContain('SEM(\"updateConsent\"')
        ->and(json_encode($always->json('revoke')))->toContain('denied');
});

it('loads google ads only with marketing consent', function () {
    config()->set('cookie-consent.sites.example.services.google_ads', [
        'id' => 'AW-TEST123',
        'category' => 'marketing',
    ]);

    expect(Blade::render('@cookieConsentHead'))->not->toContain('AW-TEST123');

    rememberMarketingConsent('custom', ['marketing' => true]);

    expect(Blade::render('@cookieConsentHead'))->toContain('AW-TEST123');
});

function marketingCookie(string $decision, array $selected = []): string
{
    $site = app(SiteResolver::class)->forHost('example.test');
    $consent = Consent::make($site, $decision, $selected, app(CategoryRegistry::class));

    return Crypt::encryptString((string) json_encode($consent->payload()));
}

function rememberMarketingConsent(string $decision, array $selected = []): void
{
    app()->forgetScopedInstances();
    CookieConsent::clearResolvedInstance();
    app()->instance('request', Request::create('http://example.test/', cookies: [
        'cookie_consent' => marketingCookie($decision, $selected),
    ]));
}
