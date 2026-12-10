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

    preg_match('/<div\b[^>]*class="cookie-consent"[^>]*>/', $html, $bar);

    expect($html)->toContain('role="region"')
        ->and($bar[0] ?? '')->not->toContain('hidden')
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

it('keeps a stored choice in the page as a hidden bar', function () {
    rememberConsent(bannerConsent('all'));

    $html = Blade::render('@cookieConsentBanner');

    preg_match('/<div\b[^>]*class="cookie-consent"[^>]*>/', $html, $bar);

    expect($bar[0] ?? '')->toContain('hidden')
        ->and($html)->toContain('role="region"');
});

it('uses the translation for the policy link until the site sets a label', function () {
    app()->setLocale('en');

    expect(Blade::render('@cookieConsentBanner'))->toContain('>Cookie policy</a>');

    config()->set('cookie-consent.sites.example.policy_label', 'Example policy');
    app()->forgetScopedInstances();
    CookieConsent::clearResolvedInstance();
    app()->instance('request', Request::create('http://example.test/'));

    expect(Blade::render('@cookieConsentBanner'))->toContain('>Example policy</a>')
        ->not->toContain('Cookie policy');
});

it('uses the policy label for the current locale', function () {
    config()->set('cookie-consent.sites.example.policy_label', [
        'cs' => 'Zásady webu',
        'en' => 'Site policy',
    ]);
    app()->forgetScopedInstances();
    CookieConsent::clearResolvedInstance();
    app()->instance('request', Request::create('http://example.test/'));
    app()->setLocale('cs');

    expect(Blade::render('@cookieConsentBanner'))->toContain('>Zásady webu</a>');

    app()->setLocale('en');

    expect(Blade::render('@cookieConsentBanner'))->toContain('>Site policy</a>');
});

it('renders the settings page with the package stylesheet and a title', function () {
    $page = $this->get('http://example.test/cookie-consent')
        ->assertOk()
        ->assertSee('<title>Settings</title>', false);

    preg_match('/<div\b[^>]*class="cookie-consent"[^>]*>/', $page->getContent(), $bar);

    expect($bar[0] ?? '')->not->toContain('hidden')
        ->and($page->getContent())->toContain('rel="stylesheet"')
        ->and($page->getContent())->toContain('/cookie-consent.css');

    $this->get('http://example.test/cookie-consent.css')
        ->assertOk()
        ->assertHeader('content-type', 'text/css; charset=UTF-8')
        ->assertSee('.cookie-consent__summary', false);
});

it('shows a stored bar on the settings page so it can be changed without javascript', function () {
    $page = $this->withUnencryptedCookie('cookie_consent', bannerConsent('all'))
        ->get('http://example.test/cookie-consent')
        ->assertOk();

    preg_match('/<div\b[^>]*class="cookie-consent"[^>]*>/', $page->getContent(), $bar);

    expect($bar[0] ?? '')->not->toContain('hidden')
        ->and($page->getContent())->toContain('role="region"');
});

it('renders the settings fallback inside the configured layout', function () {
    view()->addLocation(dirname(__DIR__).'/fixtures/views');
    config()->set('cookie-consent.settings_layout', 'settings-layout');

    $this->get('http://example.test/cookie-consent')
        ->assertOk()
        ->assertSee('class="custom-settings"', false)
        ->assertSee('role="region"', false)
        ->assertDontSee('<title>Settings</title>', false);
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
