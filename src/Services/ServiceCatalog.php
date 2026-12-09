<?php

namespace SloukaPetr\CookieConsent\Services;

use Closure;
use Illuminate\Support\Facades\Log;
use SloukaPetr\CookieConsent\Site;
use SloukaPetr\CookieConsent\UnknownServiceException;

class ServiceCatalog
{
    /**
     * @var array<string, Closure(array<string, mixed>): Service>
     */
    private array $builtins;

    /**
     * @var array<string, Closure(array<string, mixed>): Service>
     */
    private array $extensions = [];

    /**
     * @var array<string, true>
     */
    private array $warned = [];

    public function __construct()
    {
        $this->builtins = [
            'google_tag_manager' => fn (array $config): Service => new GoogleTagManager('google_tag_manager', $config),
            'google_analytics' => fn (array $config): Service => new GoogleAnalytics('google_analytics', $config),
            'google_ads' => fn (array $config): Service => new GoogleAds('google_ads', $config),
            'meta_pixel' => fn (array $config): Service => new MetaPixel('meta_pixel', $config),
            'sklik' => fn (array $config): Service => new Sklik('sklik', $config),
        ];
    }

    /**
     * @param  Closure(array<string, mixed>): Service  $factory
     */
    public function extend(string $name, Closure $factory): void
    {
        $this->extensions[$name] = $factory;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public function make(string $key, array $config): Service
    {
        $factory = $this->extensions[$key] ?? $this->builtins[$key] ?? null;

        if (! $factory instanceof Closure) {
            throw UnknownServiceException::forKey($key);
        }

        $service = $factory($config);

        if (! $service instanceof Service) {
            throw UnknownServiceException::forKey($key);
        }

        return $service;
    }

    /**
     * Enabled services for the site, in config order.
     *
     * @return list<Service>
     */
    public function forSite(Site $site): array
    {
        $services = [];

        foreach ($site->services as $key => $config) {
            $service = $this->make((string) $key, $config);

            if ($service->enabled()) {
                $services[] = $service;
            }
        }

        $this->warnWhenCountingTwice($site, $services);

        return $services;
    }

    /**
     * @param  list<Service>  $services
     */
    private function warnWhenCountingTwice(Site $site, array $services): void
    {
        if (isset($this->warned[$site->key])) {
            return;
        }

        $keys = array_map(fn (Service $service): string => $service->key(), $services);

        if (! in_array('google_tag_manager', $keys, true) || ! in_array('google_analytics', $keys, true)) {
            return;
        }

        $this->warned[$site->key] = true;

        Log::warning('Google Tag Manager and Google Analytics are both enabled for site ['.$site->key.']. Page views may be counted twice.');
    }
}
