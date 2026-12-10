<?php

use Illuminate\Support\Facades\Artisan;
use SloukaPetr\CookieConsent\CookieConsentManager;
use SloukaPetr\CookieConsent\CookieConsentServiceProvider;
use SloukaPetr\CookieConsent\Facades\CookieConsent;

it('resolves one manager for the request and a new one after the request scope ends', function () {
    expect(app()->getProvider(CookieConsentServiceProvider::class))->not->toBeNull();

    $duringRequest = CookieConsent::getFacadeRoot();

    expect($duringRequest)->toBeInstanceOf(CookieConsentManager::class)
        ->and(app(CookieConsentManager::class))->toBe($duringRequest);

    app()->forgetScopedInstances();

    expect(app(CookieConsentManager::class))->not->toBe($duringRequest);
});

it('publishes a config file that contains the package keys', function () {
    Artisan::call('vendor:publish', [
        '--tag' => 'cookie-consent-config',
        '--force' => true,
        '--no-interaction' => true,
    ]);

    $published = include config_path('cookie-consent.php');

    expect($published)->toHaveKeys([
        'cookie',
        'sites',
        'categories',
        'consent_mode',
        'services',
        'events',
        'log',
        'banner',
        'necessary_cookies',
        'settings_layout',
        'csp_nonce',
    ])
        ->and(config('cookie-consent.settings_layout'))->toBe('cookie-consent::layouts.settings')
        ->and($published['sites']['example'])->toHaveKey('policy_label')
        ->and(config('cookie-consent.log.retention_days'))->toBe(365)
        ->and(config('cookie-consent.necessary_cookies.auto'))->toBeTrue()
        ->and(config('cookie-consent.sites.example.hosts'))->toBe(['example.test', '*.example.test']);
});

it('does not keep the previous package namespace in source or tests', function () {
    $previousNamespace = 'White'.'cube';

    $offender = collect(['src', 'tests'])
        ->flatMap(function (string $directory) use ($previousNamespace): array {
            $root = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.$directory;

            return collect(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root)))
                ->filter(fn (SplFileInfo $file): bool => $file->isFile() && $file->getExtension() === 'php')
                ->map(fn (SplFileInfo $file): string => $file->getPathname())
                ->filter(fn (string $path) => str_contains((string) file_get_contents($path), $previousNamespace))
                ->all();
        })
        ->all();

    expect($offender)->toBeEmpty();
});
