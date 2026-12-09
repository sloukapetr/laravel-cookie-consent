<?php

namespace SloukaPetr\CookieConsent\Tests;

use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as Orchestra;
use SloukaPetr\CookieConsent\CookieConsentServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            CookieConsentServiceProvider::class,
        ];
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('cookie-consent', require dirname(__DIR__).'/config/cookie-consent.php');
    }
}
