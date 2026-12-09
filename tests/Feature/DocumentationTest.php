<?php

use Illuminate\Http\Request;
use SloukaPetr\CookieConsent\SiteResolver;

it('loads the readme sample and picks the site from the host', function () {
    $sample = require dirname(__DIR__).'/fixtures/readme-config.php';

    config()->set('cookie-consent.sites', $sample['sites']);
    app()->instance('request', Request::create('http://example.test/'));
    app(SiteResolver::class)->forget();

    expect(app(SiteResolver::class)->forHost('example.test')?->key)->toBe('example')
        ->and(app(SiteResolver::class)->forHost('shop.example.test')?->key)->toBe('shop')
        ->and(file_get_contents(dirname(__DIR__, 2).'/README.md'))->toContain('shop.example.test')
        ->and(file_get_contents(dirname(__DIR__, 2).'/README.md'))->toContain('Conversions API');
});

it('keeps real site names and measurement ids out of the package', function () {
    $paths = [
        dirname(__DIR__, 2).'/README.md',
        dirname(__DIR__, 2).'/UPGRADE.md',
        dirname(__DIR__, 2).'/CHANGELOG.md',
    ];

    foreach (['config', 'src', 'resources', 'tests'] as $directory) {
        $root = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.$directory;
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $paths[] = $file->getPathname();
            }
        }
    }

    $combined = implode("\n", array_map(fn (string $path): string => (string) file_get_contents($path), $paths));

    expect($combined)->not->toContain('it-'.'elektro')
        ->and($combined)->not->toContain('ridi'.'mto')
        ->and($combined)->not->toMatch('/'.'GTM'.'-(?!TEST)/')
        ->and($combined)->not->toMatch('/(?<![A-Za-z])'.'G'.'-(?!TEST)/');
});
