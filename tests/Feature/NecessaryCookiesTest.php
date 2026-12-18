<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use SloukaPetr\CookieConsent\CookieDuration;
use SloukaPetr\CookieConsent\Facades\CookieConsent;
use SloukaPetr\CookieConsent\Rendering\ConsentRenderer;
use SloukaPetr\CookieConsent\Services\BaseService;
use SloukaPetr\CookieConsent\SiteResolver;

beforeEach(function () {
    app()->instance('request', Request::create('http://example.test/'));
    app(SiteResolver::class)->forget();
    config()->set('session.cookie', 'example_session');
    config()->set('session.lifetime', 120);
    config()->set('session.expire_on_close', false);
    config()->set('cookie-consent.sites.example.services', []);
    config()->set('cookie-consent.sites.example.lifetime.accepted_days', 400);
    config()->set('cookie-consent.sites.example.lifetime.rejected_days', 180);
});

it('lists the consent cookie, the session cookie and the csrf cookie in czech', function () {
    app()->setLocale('cs');

    $html = Blade::render('@cookieConsentBanner');

    expect($html)->toContain('cookie_consent')
        ->and($html)->toContain('Ukládá vaši volbu souhlasu s cookies.')
        ->and($html)->toContain('400 dní, při odmítnutí 6 měsíců')
        ->and($html)->toContain('example_session')
        ->and($html)->toContain('Udržuje relaci prohlížeče, například přihlášení.')
        ->and($html)->toContain('2 hodiny')
        ->and($html)->toContain('XSRF-TOKEN')
        ->and($html)->toContain('Chrání odeslané formuláře před cizím požadavkem.')
        ->and($html)->not->toContain('400 days')
        ->and($html)->not->toContain('2 hours');
});

it('shows twelve months and six months for the default consent lifetimes', function () {
    config()->set('cookie-consent.sites.example.lifetime.accepted_days', 365);
    config()->set('cookie-consent.sites.example.lifetime.rejected_days', 180);
    app()->setLocale('cs');

    expect(Blade::render('@cookieConsentBanner'))->toContain('12 měsíců, při odmítnutí 6 měsíců');

    app()->setLocale('en');

    expect(Blade::render('@cookieConsentBanner'))->toContain('12 months, 6 months if rejected');
});

it('uses english duration units and keeps one lifetime when both are equal', function () {
    config()->set('cookie-consent.sites.example.lifetime.rejected_days', 400);
    app()->setLocale('en');

    $html = Blade::render('@cookieConsentBanner');

    expect($html)->toContain('400 days')
        ->and($html)->not->toContain('400 days / 400 days')
        ->and($html)->toContain('2 hours')
        ->and($html)->toContain('Stores your cookie choice.');
});

it('shows the session lifetime as until the browser closes', function () {
    config()->set('session.expire_on_close', true);
    app()->setLocale('cs');

    $html = Blade::render('@cookieConsentBanner');

    expect($html)->toContain('do zavření prohlížeče')
        ->and($html)->not->toContain('2 hodiny');

    app()->setLocale('en');

    expect(Blade::render('@cookieConsentBanner'))->toContain('until the browser closes');
});

it('hides the automatic cookies when auto is off', function () {
    config()->set('cookie-consent.necessary_cookies.auto', false);

    $html = Blade::render('@cookieConsentBanner');

    expect($html)->not->toContain('XSRF-TOKEN')
        ->and($html)->not->toContain('example_session')
        ->and($html)->not->toContain('Ukládá vaši volbu souhlasu s cookies.');
});

it('translates an english duration from a site service', function () {
    CookieConsent::extend('mine', function (array $config) {
        return new class($config) extends BaseService
        {
            public function __construct(array $config)
            {
                parent::__construct('mine', $config);
            }

            public function category(): ?string
            {
                return 'necessary';
            }

            public function name(): string
            {
                return 'Language';
            }

            public function cookies(): array
            {
                return [[
                    'name' => 'locale',
                    'prefix' => false,
                    'duration' => '400 days',
                    'description' => 'Used to remember the selected website language.',
                ]];
            }
        };
    });

    config()->set('cookie-consent.sites.example.services', [
        'mine' => ['id' => 'locale', 'category' => 'necessary'],
    ]);
    app()->setLocale('cs');

    $html = Blade::render('@cookieConsentBanner');

    expect($html)->toContain('locale')
        ->and($html)->toContain('Used to remember the selected website language.')
        ->and($html)->toContain('400 dní')
        ->and($html)->not->toContain('locale (400')
        ->and($html)->not->toContain('Language')
        ->and($html)->not->toContain('400 days');
});

it('translates hours, months and years', function () {
    app()->setLocale('cs');

    expect(CookieDuration::translate('2 hours'))->toBe('2 hodiny')
        ->and(CookieDuration::translate('12 months'))->toBe('12 měsíců')
        ->and(CookieDuration::translate('13 months'))->toBe('13 měsíců')
        ->and(CookieDuration::translate('2 years'))->toBe('2 roky')
        ->and(CookieDuration::translate('1 day'))->toBe('1 den')
        ->and(CookieDuration::translate('400 dní'))->toBe('400 dní')
        ->and(CookieDuration::fromMinutes(120))->toBe('2 hodiny')
        ->and(CookieDuration::fromMinutes(1440))->toBe('1 den');
});

it('does not put the automatic cookies into the script config', function () {
    $site = app(SiteResolver::class)->forHost('example.test');
    $config = app(ConsentRenderer::class)->clientConfig($site, null);
    $names = collect($config['services'])->flatMap(fn (array $service): array => $service['cookies'])->pluck('name');

    expect($names)->not->toContain('XSRF-TOKEN')
        ->and($names)->not->toContain('example_session')
        ->and($names)->not->toContain('cookie_consent');
});

it('keeps save choice in the footer below the cards when only necessary is shown', function () {
    app()->setLocale('cs');

    $html = Blade::render('@cookieConsentBanner');
    $css = (string) file_get_contents(dirname(__DIR__, 2).'/resources/css/cookie-consent.css');

    expect($html)->toContain('id="cookie-consent-settings"')
        ->and($html)->toContain('name="action" value="save"')
        ->and($html)->toContain('Používáme jen nezbytné cookies')
        ->and($html)->toContain('>Rozumím</button>')
        ->and($html)->toContain('>Zavřít</button>')
        ->and($html)->toContain('Vždy zapnuté')
        ->and($html)->toContain('cookie-consent__switch')
        ->and($html)->toContain('cookie-consent__lock')
        ->and($html)->not->toContain('value="accept_all"')
        ->and($html)->not->toContain('Odmítnout vše')
        ->and($html)->not->toContain('Přijmout vše')
        ->and($html)->not->toContain('měřit návštěvnost')
        ->and($html)->not->toContain('cookie-consent-statistics')
        ->and($html)->toContain('class="cookie-consent__footer"')
        ->and($css)->toContain('.cookie-consent__footer')
        ->and($css)->toContain('justify-content: flex-end')
        ->and($css)->toContain('--cookie-consent-category-max-width: 24rem')
        ->and($css)->not->toContain('auto-fit');
});
