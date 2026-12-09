<?php

use Illuminate\Http\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use SloukaPetr\CookieConsent\Facades\CookieConsent;
use SloukaPetr\CookieConsent\SiteResolver;

it('selects the site with an exact host', function () {
    configureSites([
        'www' => ['hosts' => ['www.example.test']],
        'shop' => ['hosts' => ['shop.example.test']],
    ]);
    useHost('www.example.test');

    expect(CookieConsent::site()?->key)->toBe('www');
});

it('selects the site with a wildcard host', function () {
    configureSites([
        'docs' => ['hosts' => ['*.example.test']],
    ]);

    useHost('docs.example.test');
    expect(CookieConsent::site()?->key)->toBe('docs');

    useHost('example.test');
    expect(CookieConsent::site())->toBeNull();
});

it('selects the site from a config reference and uses the url host', function () {
    config(['app.domains.shop' => 'https://shop.example.test/catalog']);
    configureSites([
        'shop' => ['hosts' => ['@app.domains.shop']],
    ]);
    useHost('shop.example.test');

    expect(CookieConsent::site()?->key)->toBe('shop');
});

it('keeps the first matching site', function () {
    configureSites([
        'first' => ['hosts' => ['www.example.test']],
        'second' => ['hosts' => ['www.example.test']],
    ]);
    useHost('www.example.test');

    expect(CookieConsent::site()?->key)->toBe('first');
});

it('uses a catch-all site only when no earlier site matches', function () {
    configureSites([
        'www' => ['hosts' => ['www.example.test']],
        'other' => ['hosts' => ['*']],
    ]);

    useHost('www.example.test');
    expect(CookieConsent::site()?->key)->toBe('www');

    useHost('shop.example.test');
    expect(CookieConsent::site()?->key)->toBe('other');
});

it('returns null when no site matches', function () {
    configureSites([
        'www' => ['hosts' => ['www.example.test']],
    ]);
    useHost('shop.example.test');

    expect(CookieConsent::site())->toBeNull();
});

it('still matches a later site when the catch-all is not last and warns once', function () {
    configureSites([
        'other' => ['hosts' => ['*']],
        'www' => ['hosts' => ['www.example.test']],
    ]);
    $warnings = [];
    Log::listen(function (MessageLogged $event) use (&$warnings): void {
        if ($event->level === 'warning') {
            $warnings[] = $event->message;
        }
    });

    useHost('www.example.test');
    expect(CookieConsent::site()?->key)->toBe('www');

    useHost('shop.example.test');
    expect(CookieConsent::site()?->key)->toBe('other')
        ->and($warnings)->toHaveCount(1);
});

it('resolves a policy route, an absolute url, and a locale map', function () {
    Route::get('/cookies', fn () => 'cookies')->name('example.cookies');
    app('router')->getRoutes()->refreshNameLookups();
    configureSites([
        'routed' => [
            'hosts' => ['www.example.test'],
            'policy' => 'example.cookies',
        ],
        'linked' => [
            'hosts' => ['shop.example.test'],
            'policy' => 'https://example.test/cookies',
        ],
        'translated' => [
            'hosts' => ['docs.example.test'],
            'policy' => [
                'cs' => 'https://example.test/cs',
                'en' => 'https://example.test/en',
            ],
        ],
    ]);

    useHost('www.example.test');
    expect(CookieConsent::site()?->policyUrl())->toBe(route('example.cookies'));

    useHost('shop.example.test');
    expect(CookieConsent::site()?->policyUrl())->toBe('https://example.test/cookies');

    app()->setLocale('cs');
    useHost('docs.example.test');
    expect(CookieConsent::site()?->policyUrl())->toBe('https://example.test/cs');

    app()->setLocale('fr');
    app()->setFallbackLocale('en');
    useHost('docs.example.test');
    expect(CookieConsent::site()?->policyUrl())->toBe('https://example.test/en');
});

/**
 * @param  array<string, array<string, mixed>>  $sites
 */
function configureSites(array $sites): void
{
    config(['cookie-consent.sites' => $sites]);
}

function useHost(string $host): void
{
    app()->instance('request', Request::create('http://'.$host.'/'));
    app(SiteResolver::class)->forget();
}
