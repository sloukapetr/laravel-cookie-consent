<?php

use Illuminate\Http\Request;
use SloukaPetr\CookieConsent\CategoryRegistry;
use SloukaPetr\CookieConsent\ConsentSignals;
use SloukaPetr\CookieConsent\Facades\CookieConsent;
use SloukaPetr\CookieConsent\SiteResolver;
use SloukaPetr\CookieConsent\UnknownConsentSignalException;

it('denies advertising and analytics signals when nothing optional is accepted', function () {
    $signals = ConsentSignals::fromCategories([]);

    expect($signals)->toBe([
        'ad_storage' => 'denied',
        'ad_user_data' => 'denied',
        'ad_personalization' => 'denied',
        'analytics_storage' => 'denied',
        'functionality_storage' => 'denied',
        'personalization_storage' => 'denied',
        'security_storage' => 'granted',
    ]);
});

it('grants only the statistics signal when that category is accepted', function () {
    $signals = ConsentSignals::fromCategories(['statistics']);

    expect($signals['analytics_storage'])->toBe('granted')
        ->and($signals['ad_storage'])->toBe('denied')
        ->and($signals['ad_user_data'])->toBe('denied')
        ->and($signals['ad_personalization'])->toBe('denied')
        ->and($signals['functionality_storage'])->toBe('denied')
        ->and($signals['security_storage'])->toBe('granted');
});

it('grants the three advertising signals when marketing is accepted', function () {
    $signals = ConsentSignals::fromCategories(['marketing']);

    expect($signals['ad_storage'])->toBe('granted')
        ->and($signals['ad_user_data'])->toBe('granted')
        ->and($signals['ad_personalization'])->toBe('granted')
        ->and($signals['analytics_storage'])->toBe('denied')
        ->and($signals['security_storage'])->toBe('granted');
});

it('uses a custom category mapping', function () {
    config()->set('cookie-consent.categories.media', [
        'required' => false,
        'signals' => ['ad_storage'],
    ]);

    $signals = ConsentSignals::fromCategories(['media']);

    expect($signals['ad_storage'])->toBe('granted')
        ->and($signals['ad_user_data'])->toBe('denied')
        ->and($signals['ad_personalization'])->toBe('denied');
});

it('rejects an unknown consent signal', function () {
    config()->set('cookie-consent.categories.marketing.signals', ['not_a_signal']);

    expect(fn () => ConsentSignals::fromCategories([]))
        ->toThrow(UnknownConsentSignalException::class, 'Unknown consent signal [not_a_signal] on category [marketing].');
});

it('limits the categories a site shows', function () {
    config()->set('cookie-consent.sites', [
        'www' => [
            'hosts' => ['www.example.test'],
            'categories' => ['necessary', 'statistics'],
            'services' => [
                'google_analytics' => ['id' => 'G-TEST123', 'category' => 'statistics'],
                'google_ads' => ['id' => 'AW-TEST123', 'category' => 'marketing'],
            ],
        ],
    ]);
    app()->instance('request', Request::create('http://www.example.test/'));

    expect(collect(CookieConsent::categories())->map->key->all())
        ->toBe(['necessary', 'statistics']);
});

it('hides a category that has no service until empty categories are allowed', function () {
    config()->set('cookie-consent.sites', [
        'www' => [
            'hosts' => ['www.example.test'],
            'services' => [
                'google_analytics' => ['id' => 'G-TEST123', 'category' => 'statistics'],
            ],
        ],
    ]);
    app()->instance('request', Request::create('http://www.example.test/'));

    expect(collect(CookieConsent::categories())->map->key->all())
        ->toBe(['necessary', 'statistics']);

    config()->set('cookie-consent.banner.show_empty_categories', true);
    app(SiteResolver::class)->forget();

    expect(collect(CookieConsent::categories())->map->key->all())
        ->toBe(['necessary', 'preferences', 'statistics', 'marketing']);
});

it('translates category names', function () {
    app()->setLocale('cs');
    $czech = collect(app(CategoryRegistry::class)->all())->firstWhere('key', 'necessary');

    app()->setLocale('en');
    $english = collect(app(CategoryRegistry::class)->all())->firstWhere('key', 'necessary');

    expect($czech?->title)->toBe('Nezbytné')
        ->and($english?->title)->toBe('Necessary');
});
