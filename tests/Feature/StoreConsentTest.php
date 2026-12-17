<?php

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Livewire\Livewire;
use Livewire\LivewireServiceProvider;
use SloukaPetr\CookieConsent\CategoryRegistry;
use SloukaPetr\CookieConsent\Consent;
use SloukaPetr\CookieConsent\Facades\CookieConsent;
use SloukaPetr\CookieConsent\Livewire\CookieConsentBanner;
use SloukaPetr\CookieConsent\SiteResolver;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

beforeEach(function () {
    config()->set('cookie-consent.sites.example.services', [
        'meta_pixel' => ['id' => 'PIXEL-TEST', 'category' => 'marketing'],
        'google_ads' => ['id' => 'AW-TEST123', 'category' => 'marketing'],
    ]);
});

it('stores accept, reject and a custom choice from a post and redirects back', function () {
    $this->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class]);

    $this->from('http://example.test/page')
        ->post('http://example.test/cookie-consent', ['action' => 'accept_all'])
        ->assertRedirect('http://example.test/page');

    $this->from('http://example.test/page')
        ->post('http://example.test/cookie-consent', ['action' => 'reject_all'])
        ->assertRedirect('http://example.test/page');

    $response = $this->from('http://example.test/page')
        ->post('http://example.test/cookie-consent', [
            'action' => 'save',
            'categories' => ['necessary' => '0', 'statistics' => '1'],
        ]);

    $response->assertRedirect('http://example.test/page');

    $cookie = collect($response->headers->getCookies())->first(
        fn (SymfonyCookie $cookie): bool => $cookie->getName() === 'cookie_consent' && $cookie->getExpiresTime() > now()->getTimestamp(),
    );
    $payload = json_decode(Crypt::decryptString($cookie->getValue()), true);

    expect($payload['categories']['necessary'])->toBeTrue()
        ->and($payload['decision'])->toBe('custom');
});

it('drops consent cookies that were stored on another domain', function () {
    $this->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class]);

    $response = $this->postJson('http://example.test/cookie-consent', ['action' => 'reject_all']);

    $response->assertOk();

    $cookies = collect($response->headers->getCookies())->filter(
        fn (SymfonyCookie $cookie): bool => $cookie->getName() === 'cookie_consent',
    );
    $live = $cookies->first(fn (SymfonyCookie $cookie): bool => $cookie->getExpiresTime() > now()->getTimestamp());
    $shadow = $cookies->first(fn (SymfonyCookie $cookie): bool => $cookie->getDomain() === '.example.test');

    expect($live)->not->toBeNull()
        ->and($live->getDomain())->toBeNull()
        ->and($shadow)->not->toBeNull()
        ->and($shadow->getExpiresTime())->toBeLessThan(now()->getTimestamp());
});

it('returns signals and scripts as json', function () {
    $this->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class]);

    $this->postJson('http://example.test/cookie-consent', ['action' => 'accept_all'])
        ->assertOk()
        ->assertJsonPath('decision', 'all')
        ->assertJsonPath('signals.analytics_storage', 'granted')
        ->assertJsonPath('signals.ad_storage', 'granted');
});

it('expires marketing cookies when marketing is revoked', function () {
    $this->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class]);
    $value = consentCookie('all');

    $response = $this->withCredentials()
        ->withUnencryptedCookie('cookie_consent', $value)
        ->postJson('http://example.test/cookie-consent', ['action' => 'reject_all']);

    $response->assertOk();
    $expired = collect($response->headers->getCookies())->first(
        fn (SymfonyCookie $cookie): bool => $cookie->getName() === '_fbp',
    );

    expect($expired)->not->toBeNull()
        ->and($expired->getExpiresTime())->toBeLessThan(now()->getTimestamp())
        ->and($response->json('revoke.0.js'))->toContain('fbq("consent","revoke")');
});

it('rejects a post without a csrf token', function () {
    $this->app['env'] = 'production';

    $this->postJson('http://example.test/cookie-consent', ['action' => 'accept_all'])
        ->assertStatus(419);
});

it('stores the same choice through the livewire component', function () {
    $this->app->register(LivewireServiceProvider::class);
    Livewire::component('cookie-consent', CookieConsentBanner::class);
    config()->set('cookie-consent.sites.example.hosts', ['*']);
    app()->forgetScopedInstances();
    CookieConsent::clearResolvedInstance();

    Livewire::test(CookieConsentBanner::class)
        ->call('acceptAll')
        ->assertDispatched('cookie-consent-stored');

    expect(collect(Cookie::getQueuedCookies())->map->getName()->all())->toContain('cookie_consent');
});

function consentCookie(string $decision, array $selected = []): string
{
    $site = app(SiteResolver::class)->forHost('example.test');
    $consent = Consent::make($site, $decision, $selected, app(CategoryRegistry::class));

    return Crypt::encryptString((string) json_encode($consent->payload()));
}
