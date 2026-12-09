<?php

namespace SloukaPetr\CookieConsent\Facades;

use Illuminate\Support\Facades\Facade;
use SloukaPetr\CookieConsent\CookieConsentManager;

/**
 * @method static Site|null site()
 * @method static list<Category> categories()
 * @method static Consent|null current()
 * @method static Consent|null store(string $decision, array $categories = [])
 * @method static void extend(string $name, \Closure $factory)
 * @method static void event(string $name, array $data = [], string $category = 'statistics')
 *
 * @see CookieConsentManager
 */
class CookieConsent extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return CookieConsentManager::class;
    }
}
