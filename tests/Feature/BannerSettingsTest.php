<?php

use Illuminate\Http\Request;
use SloukaPetr\CookieConsent\Rendering\ConsentRenderer;
use SloukaPetr\CookieConsent\SiteResolver;

beforeEach(function () {
    app()->instance('request', Request::create('http://example.test/'));
    app(SiteResolver::class)->forget();
});

function renderBannerView(bool $livewire): string
{
    $site = app(SiteResolver::class)->forHost('example.test');

    return view('cookie-consent::banner', app(ConsentRenderer::class)->viewData($site, force: false, livewire: $livewire))->render();
}

it('puts the categories in their own container and the footer below it', function (bool $livewire) {
    $html = renderBannerView($livewire);

    $categories = strpos($html, 'class="cookie-consent__categories"');
    $lastCategory = strrpos($html, 'class="cookie-consent__category"');
    $footer = strpos($html, 'class="cookie-consent__footer"');

    expect($categories)->not->toBeFalse()
        ->and($footer)->toBeGreaterThan($lastCategory)
        ->and($lastCategory)->toBeGreaterThan($categories);

    preg_match('/<div class="cookie-consent__footer">(.*?)<\/div>/s', $html, $footerMatch);

    expect(substr_count($footerMatch[1] ?? '', '<button'))->toBe(3);
})->with([false, true]);

it('renders the footer buttons in the plain form variant', function () {
    preg_match('/<div class="cookie-consent__footer">(.*?)<\/div>/s', renderBannerView(false), $footer);

    expect($footer[1] ?? '')
        ->toMatch('/value="reject_all".*value="accept_all".*value="save"/s');
});

it('renders the footer buttons in the livewire variant', function () {
    preg_match('/<div class="cookie-consent__footer">(.*?)<\/div>/s', renderBannerView(true), $footer);

    expect($footer[1] ?? '')
        ->toMatch('/wire:click="rejectAll".*wire:click="acceptAll".*type="submit"/s');
});

it('hides the top actions without javascript', function () {
    expect(renderBannerView(false))->toMatch('/<noscript><style>[^<]*\.cookie-consent__actions\{display:none\}/');
});

it('ships styles for the settings mode', function () {
    $css = file_get_contents(dirname(__DIR__, 2).'/resources/css/cookie-consent.css');

    expect($css)->toMatch('/\.cookie-consent__details \{\s*display: flex;\s*flex-direction: column;/')
        ->and($css)->toMatch('/\.cookie-consent__categories \{\s*display: grid;/')
        ->and($css)->not->toContain('.cookie-consent__details > .cookie-consent__choice')
        ->and($css)->toContain('[data-cookie-consent-open] .cookie-consent__actions');
});
