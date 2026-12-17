<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use SloukaPetr\CookieConsent\Facades\CookieConsent;
use SloukaPetr\CookieConsent\SiteResolver;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

it('stores a consent and reads it back from the cookie', function () {
    useConsentHost();

    $stored = CookieConsent::store('all', []);
    replayConsentCookie();

    $read = CookieConsent::current();

    expect($read?->id)->toBe($stored?->id)
        ->and($read?->decision)->toBe('all')
        ->and($read?->isGranted('statistics'))->toBeTrue()
        ->and($read?->signals()['analytics_storage'])->toBe('granted')
        ->and(CookieConsent::current())->toBe($read);
});

it('ignores a consent stored for another version', function () {
    useConsentHost();
    CookieConsent::store('all', []);
    config()->set('cookie-consent.sites.example.consent_version', 2);

    replayConsentCookie();

    expect(CookieConsent::current())->toBeNull();
});

it('ignores an expired consent', function () {
    useConsentHost();
    CookieConsent::store('all', []);
    replayConsentCookie(function (array $payload): array {
        $payload['exp'] = now()->subDay()->getTimestamp();

        return $payload;
    });

    expect(CookieConsent::current())->toBeNull();
});

it('keeps a rejection for fewer days than an acceptance', function () {
    useConsentHost();
    $rejected = CookieConsent::store('necessary', []);

    expect($rejected?->expiresAt - $rejected?->givenAt)->toBe(180 * 86400)
        ->and($rejected?->isGranted('marketing'))->toBeFalse();

    app()->forgetScopedInstances();
    CookieConsent::clearResolvedInstance();
    useConsentHost();
    $accepted = CookieConsent::store('custom', ['statistics' => true]);

    expect($accepted?->expiresAt - $accepted?->givenAt)->toBe(365 * 86400)
        ->and($accepted?->isGranted('statistics'))->toBeTrue()
        ->and($accepted?->isGranted('marketing'))->toBeFalse();
});

it('cannot turn necessary cookies off', function () {
    useConsentHost();

    $consent = CookieConsent::store('custom', ['necessary' => false]);

    expect($consent?->isGranted('necessary'))->toBeTrue();
});

it('reads a valid consent when an older copy of the same cookie does not decrypt', function () {
    useConsentHost();
    $stored = CookieConsent::store('necessary', []);
    $queued = collect(Cookie::getQueuedCookies())->first(
        fn (SymfonyCookie $cookie): bool => $cookie->getName() === 'cookie_consent',
    );
    $valid = rawurlencode((string) $queued?->getValue());

    app()->forgetScopedInstances();
    CookieConsent::clearResolvedInstance();
    app()->instance('request', Request::create('http://example.test/', server: [
        'HTTP_COOKIE' => 'cookie_consent=not-a-cookie; cookie_consent='.$valid,
    ]));
    app(SiteResolver::class)->forget();

    expect(CookieConsent::current()?->decision)->toBe('necessary')
        ->and(CookieConsent::current()?->id)->toBe($stored?->id);
});

it('treats a damaged cookie as no consent', function () {
    useConsentHost();
    app()->instance('request', Request::create('http://example.test/', cookies: [
        'cookie_consent' => 'not-a-cookie',
    ]));
    app(SiteResolver::class)->forget();

    expect(CookieConsent::current())->toBeNull();
});

it('deletes the legacy cookies named by the site when a choice is stored', function () {
    config()->set('cookie-consent.sites', [
        'www' => [
            'hosts' => ['www.example.test'],
            'legacy_cookies' => ['old_analytics'],
        ],
    ]);
    useConsentHost('www.example.test');

    CookieConsent::store('necessary', []);

    $legacy = collect(CookieConsent::extraCookies())->first(
        fn (SymfonyCookie $cookie): bool => $cookie->getName() === 'old_analytics',
    );

    expect($legacy)->not->toBeNull()
        ->and($legacy->getExpiresTime())->toBeLessThan(now()->getTimestamp());
});

it('does not delete extra cookies when the legacy list is empty', function () {
    useConsentHost();

    CookieConsent::store('all', []);

    expect(collect(Cookie::getQueuedCookies())->map->getName()->all())->toBe(['cookie_consent']);
});

function useConsentHost(string $host = 'example.test'): void
{
    app()->instance('request', Request::create('http://'.$host.'/'));
    app(SiteResolver::class)->forget();
}

function replayConsentCookie(?callable $change = null): void
{
    $name = CookieConsent::site()->cookie['name'];
    $queued = collect(Cookie::getQueuedCookies())->first(
        fn (SymfonyCookie $cookie): bool => $cookie->getName() === $name,
    );
    $payload = json_decode(Crypt::decryptString($queued->getValue()), true);
    $payload = $change instanceof Closure ? $change($payload) : $payload;
    $host = request()->getHost();

    app()->forgetScopedInstances();
    CookieConsent::clearResolvedInstance();
    app()->instance('request', Request::create('http://'.$host.'/', cookies: [
        $name => Crypt::encryptString((string) json_encode($payload)),
    ]));
}
