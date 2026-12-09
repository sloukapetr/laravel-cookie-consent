<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use SloukaPetr\CookieConsent\Facades\CookieConsent;
use SloukaPetr\CookieConsent\IpAddress;
use SloukaPetr\CookieConsent\Models\ConsentLog;
use SloukaPetr\CookieConsent\SiteResolver;

beforeEach(function () {
    $this->loadMigrationsFrom(dirname(__DIR__, 2).'/database/migrations');
    $this->artisan('migrate');
    app()->instance('request', Request::create('http://example.test/', server: [
        'REMOTE_ADDR' => '203.0.113.9',
    ]));
    app(SiteResolver::class)->forget();
});

it('writes nothing while the log is disabled', function () {
    CookieConsent::store('all', []);

    expect(ConsentLog::query()->count())->toBe(0);
});

it('writes accept, reject and save, and marks a later refusal as withdraw', function () {
    config()->set('cookie-consent.log.enabled', true);

    CookieConsent::store('all', []);
    CookieConsent::store('necessary', []);
    app()->forgetScopedInstances();
    CookieConsent::clearResolvedInstance();
    app()->instance('request', Request::create('http://example.test/'));
    app(SiteResolver::class)->forget();
    CookieConsent::store('custom', ['statistics' => true]);

    expect(ConsentLog::query()->pluck('decision')->all())->toBe(['all', 'withdraw', 'custom']);
});

it('anonymizes ip addresses and can omit them', function () {
    expect(IpAddress::anonymize('203.0.113.9'))->toBe('203.0.113.0')
        ->and(IpAddress::anonymize('2001:db8:1234:5678::1'))->toBe('2001:db8:1234::');

    config()->set('cookie-consent.log.enabled', true);
    CookieConsent::store('all', []);

    expect(ConsentLog::query()->value('ip'))->toBe('203.0.113.0');

    config()->set('cookie-consent.log.ip', 'none');
    CookieConsent::store('necessary', []);

    expect(ConsentLog::query()->latest('id')->value('ip'))->toBeNull();

    config()->set('cookie-consent.log.ip', 'anonymized');
    app()->instance('request', Request::create('http://example.test/', server: [
        'REMOTE_ADDR' => '2001:db8:1234:5678::1',
    ]));
    app(SiteResolver::class)->forget();
    CookieConsent::store('all', []);

    expect(ConsentLog::query()->latest('id')->value('ip'))->toBe('2001:db8:1234::');
});

it('stores a shortened user agent only when that is enabled', function () {
    config()->set('cookie-consent.log.enabled', true);
    config()->set('cookie-consent.log.user_agent', true);
    app()->instance('request', Request::create('http://example.test/', server: [
        'REMOTE_ADDR' => '203.0.113.9',
        'HTTP_USER_AGENT' => str_repeat('a', 300),
    ]));
    app(SiteResolver::class)->forget();

    CookieConsent::store('all', []);

    expect(strlen((string) ConsentLog::query()->value('user_agent')))->toBe(255);
});

it('prunes only logs older than the retention', function () {
    config()->set('cookie-consent.log.enabled', true);
    ConsentLog::query()->create([
        'consent_id' => '11111111-1111-1111-1111-111111111111',
        'site' => 'example',
        'version' => 1,
        'decision' => 'all',
        'categories' => ['necessary' => true],
        'created_at' => now()->subDays(400),
    ]);
    ConsentLog::query()->create([
        'consent_id' => '22222222-2222-2222-2222-222222222222',
        'site' => 'example',
        'version' => 1,
        'decision' => 'all',
        'categories' => ['necessary' => true],
        'created_at' => now()->subDays(10),
    ]);

    $this->artisan('cookie-consent:prune')->assertSuccessful();

    expect(ConsentLog::query()->pluck('consent_id')->all())
        ->toBe(['22222222-2222-2222-2222-222222222222']);
});

it('schedules prune only while the log is enabled', function () {
    $disabled = collect(app(Schedule::class)->events())
        ->map(fn ($event) => $event->command)
        ->implode(' ');

    expect($disabled)->not->toContain('cookie-consent:prune');

    config()->set('cookie-consent.log.enabled', true);
    app()->forgetInstance(Schedule::class);

    $enabled = collect(app(Schedule::class)->events())
        ->map(fn ($event) => $event->command)
        ->implode(' ');

    expect($enabled)->toContain('cookie-consent:prune');
});

it('keeps the choice when the log database fails', function () {
    config()->set('cookie-consent.log.enabled', true);
    config()->set('cookie-consent.log.connection', 'missing-log-connection');

    $messages = [];
    Log::listen(function ($log) use (&$messages): void {
        $messages[] = $log->message;
    });

    expect(CookieConsent::store('all', []))->not->toBeNull()
        ->and(implode(' ', $messages))->toContain('Cookie consent log failed');
});
