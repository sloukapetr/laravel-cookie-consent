<?php

namespace SloukaPetr\CookieConsent\Rendering;

use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\View;
use SloukaPetr\CookieConsent\Category;
use SloukaPetr\CookieConsent\CategoryRegistry;
use SloukaPetr\CookieConsent\Consent;
use SloukaPetr\CookieConsent\ConsentSignals;
use SloukaPetr\CookieConsent\CookieConsentManager;
use SloukaPetr\CookieConsent\CookieDuration;
use SloukaPetr\CookieConsent\NecessaryCookies;
use SloukaPetr\CookieConsent\Services\Service;
use SloukaPetr\CookieConsent\Services\ServiceCatalog;
use SloukaPetr\CookieConsent\Site;

class ConsentRenderer
{
    public function __construct(
        private CookieConsentManager $consent,
        private ServiceCatalog $services,
        private CategoryRegistry $categories,
        private NecessaryCookies $necessaryCookies,
    ) {}

    public function head(): string
    {
        $site = $this->consent->site();

        if (! $site instanceof Site) {
            return '';
        }

        $current = $this->consent->current();
        $signals = $current?->signals() ?? ConsentSignals::fromCategories([]);
        $html = '';

        if (config('cookie-consent.consent_mode.enabled', true)) {
            $html .= $this->decorate($this->consentScript($site, $current, $signals));
        }

        foreach ($this->services->forSite($site) as $service) {
            if ($this->shouldLoad($service, $current)) {
                $html .= $this->decorate($service->headHtml($signals));
            }
        }

        return $html;
    }

    public function banner(bool $force = false): string
    {
        $site = $this->consent->site();

        if (! $site instanceof Site) {
            $this->consent->pullEvents();

            return '';
        }

        return View::make('cookie-consent::banner', $this->viewData($site, $force))->render();
    }

    /**
     * @return array<string, mixed>
     */
    public function viewData(Site $site, bool $force = false, bool $livewire = false): array
    {
        $current = $this->consent->current();
        $categories = $this->consent->categories();

        return [
            'hidden' => ! $force && $current instanceof Consent,
            'livewire' => $livewire,
            'site' => $site,
            'categories' => $categories,
            'hasOptionalCategories' => $this->hasOptional($categories),
            'intro' => $this->intro($categories),
            'services' => $this->groupedServices($site),
            'necessaryCookies' => $this->necessaryCookies->forSite($site),
            'consent' => $current,
            'policy' => $site->policyUrl(),
            'policyLabel' => $site->policyLinkLabel() ?? __('cookie-consent::cookie-consent.policy'),
            'action' => route('cookie-consent.store'),
            'nonce' => $this->nonce(),
            'config' => $this->clientConfig($site, $current),
            'events' => $this->eventScript($site, $current),
            'bodies' => $this->bodies($site, $current),
            'javascript' => $this->javascript(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function clientConfig(Site $site, ?Consent $current): array
    {
        $signals = $current?->signals() ?? ConsentSignals::fromCategories([]);

        return [
            'decision' => $current?->decision,
            'categories' => $current?->categories ?? $this->categoryMap(false),
            'signals' => $signals,
            'route' => route('cookie-consent.store'),
            'settings' => route('cookie-consent.settings'),
            'event' => (string) config('cookie-consent.events.data_layer', 'cookie_consent_update'),
            'services' => array_map(fn (Service $service): array => [
                'key' => $service->key(),
                'id' => $service->id(),
                'category' => $service->category(),
                'cookies' => $this->presentCookies($service->cookies()),
                'grant' => $service->grantJs($signals),
                'revoke' => $service->revokeJs($signals),
                'events' => $service->events(),
                'conversions' => $service->conversions(),
            ], $this->services->forSite($site)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function response(?Consent $previous, ?Consent $current): array
    {
        $site = $this->consent->site();
        $signals = $current?->signals() ?? ConsentSignals::fromCategories([]);
        $scripts = [];
        $grant = [];
        $revoke = [];
        $remove = [];
        $cookies = [];

        if ($site instanceof Site && $current instanceof Consent) {
            foreach ($this->services->forSite($site) as $service) {
                $wasCovered = $this->covers($service, $previous);
                $isCovered = $this->covers($service, $current);
                $wasLoaded = $this->shouldLoad($service, $previous);
                $isLoaded = $this->shouldLoad($service, $current);

                if ($isLoaded && ! $wasLoaded) {
                    $scripts[] = [
                        'key' => $service->key(),
                        'category' => $service->category(),
                        'html' => $this->decorate($service->headHtml($signals)),
                    ];
                } elseif ($isCovered && ! $wasCovered && $wasLoaded) {
                    $js = $service->grantJs($signals);

                    if ($js !== '') {
                        $grant[] = ['key' => $service->key(), 'js' => $js];
                    }
                }

                if ($wasCovered && ! $isCovered) {
                    $js = $service->revokeJs($signals);

                    if ($js !== '') {
                        $revoke[] = ['key' => $service->key(), 'js' => $js];
                    }

                    if ($wasLoaded && ! $isLoaded) {
                        $remove[] = $service->key();
                    }

                    foreach ($service->cookies() as $cookie) {
                        $cookies[] = $cookie;
                    }
                }
            }
        }

        return [
            'decision' => $current?->decision,
            'categories' => $current?->categories ?? [],
            'signals' => $signals,
            'cookies' => $cookies,
            'scripts' => $scripts,
            'grant' => $grant,
            'revoke' => $revoke,
            'remove' => $remove,
        ];
    }

    /**
     * @return list<array{name: string, prefix: bool, domains: list<string|null>}>
     */
    public function revokedCookies(?Consent $previous, Consent $current): array
    {
        $cookies = [];

        foreach ($this->response($previous, $current)['cookies'] as $cookie) {
            if (! is_array($cookie) || ! is_string($cookie['name'] ?? null)) {
                continue;
            }

            $cookies[] = [
                'name' => $cookie['name'],
                'prefix' => (bool) ($cookie['prefix'] ?? false),
                'domains' => $this->cookieDomains(),
            ];
        }

        return $cookies;
    }

    public function nonce(): ?string
    {
        $configured = config('cookie-consent.csp_nonce');

        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        if (is_callable($configured)) {
            $value = $configured();

            return is_string($value) && $value !== '' ? $value : null;
        }

        if (! class_exists(Vite::class)) {
            return null;
        }

        $value = app(Vite::class)->cspNonce();

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function shouldLoad(Service $service, ?Consent $consent): bool
    {
        return $service->loadImmediately() || $this->covers($service, $consent);
    }

    public function covers(Service $service, ?Consent $consent): bool
    {
        if (! $consent instanceof Consent) {
            return false;
        }

        $category = $service->category();

        if ($category === null) {
            foreach ($this->categories->all() as $defined) {
                if (! $defined->required && $consent->isGranted($defined->key)) {
                    return true;
                }
            }

            return false;
        }

        return $consent->isGranted($category);
    }

    /**
     * @return list<string|null>
     */
    public function cookieDomains(): array
    {
        $site = $this->consent->site();
        $domains = [null];

        if ($site instanceof Site && is_string($site->cookie['domain']) && $site->cookie['domain'] !== '') {
            $domains[] = $site->cookie['domain'];
        }

        $host = request()->getHost();
        $parts = array_values(array_filter(explode('.', $host), fn (string $part): bool => $part !== ''));

        if (count($parts) >= 2) {
            $domains[] = '.'.implode('.', array_slice($parts, -2));
        }

        return array_values(array_unique($domains, SORT_REGULAR));
    }

    /**
     * @param  array<string, string>  $signals
     */
    private function consentScript(Site $site, ?Consent $current, array $signals): string
    {
        $default = ConsentSignals::fromCategories([]);
        $default['wait_for_update'] = (int) config('cookie-consent.consent_mode.wait_for_update', 500);
        $js = 'window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}';
        $js .= "gtag('consent','default',".json_encode($default, JSON_THROW_ON_ERROR).');';

        if ($site->adsDataRedaction) {
            $js .= "gtag('set','ads_data_redaction',true);";
        }

        if ($site->urlPassthrough) {
            $js .= "gtag('set','url_passthrough',true);";
        }

        if ($current instanceof Consent) {
            $js .= "gtag('consent','update',".json_encode($signals, JSON_THROW_ON_ERROR).');';
        }

        return '<script>'.$js.'</script>';
    }

    private function eventScript(Site $site, ?Consent $current): string
    {
        $events = $this->consent->pullEvents();

        if ($events === [] || ! $current instanceof Consent) {
            return '';
        }

        $lines = ['window.dataLayer=window.dataLayer||[];'];
        $services = $this->services->forSite($site);

        foreach ($events as $event) {
            if (! $current->isGranted($event['category'])) {
                continue;
            }

            $lines[] = 'dataLayer.push('.json_encode(['event' => $event['name']] + $event['data'], JSON_THROW_ON_ERROR).');';

            foreach ($services as $service) {
                if ($service->category() !== null && $service->category() !== $event['category']) {
                    continue;
                }

                $js = $service->trackJs($event['name'], $event['data']);

                if ($js !== '') {
                    $lines[] = $js;
                }
            }
        }

        if (count($lines) === 1) {
            return '';
        }

        return $this->decorate('<script>'.implode('', $lines).'</script>');
    }

    private function bodies(Site $site, ?Consent $current): string
    {
        $html = '';

        foreach ($this->services->forSite($site) as $service) {
            if ($this->shouldLoad($service, $current)) {
                $html .= $service->bodyHtml();
            }
        }

        return $html;
    }

    /**
     * @param  list<array<string, mixed>>  $cookies
     * @return list<array<string, mixed>>
     */
    private function presentCookies(array $cookies): array
    {
        return array_map(function (array $cookie): array {
            $cookie['duration'] = CookieDuration::translate((string) ($cookie['duration'] ?? ''));

            return $cookie;
        }, $cookies);
    }

    /**
     * @param  list<Category>  $categories
     */
    private function hasOptional(array $categories): bool
    {
        foreach ($categories as $category) {
            if (! $category->required) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<Category>  $categories
     */
    private function intro(array $categories): string
    {
        $keys = [];

        foreach ($categories as $category) {
            if (! $category->required) {
                $keys[] = $category->key;
            }
        }

        if ($keys === []) {
            return (string) __('cookie-consent::cookie-consent.text_necessary_only');
        }

        $parts = [(string) __('cookie-consent::cookie-consent.text_necessary_always')];

        foreach (['statistics', 'marketing', 'preferences'] as $key) {
            if (in_array($key, $keys, true)) {
                $parts[] = (string) __("cookie-consent::cookie-consent.text_{$key}");
            }
        }

        if (array_diff($keys, ['statistics', 'marketing', 'preferences']) !== []) {
            $parts[] = (string) __('cookie-consent::cookie-consent.text_optional');
        }

        return implode(' ', $parts);
    }

    /**
     * @return array<string, list<Service>>
     */
    private function groupedServices(Site $site): array
    {
        $grouped = [];

        foreach ($this->services->forSite($site) as $service) {
            $grouped[$service->category() ?? 'optional'][] = $service;
        }

        return $grouped;
    }

    /**
     * @return array<string, bool>
     */
    private function categoryMap(bool $requiredOnly): array
    {
        $map = [];

        foreach ($this->categories->all() as $category) {
            $map[$category->key] = $requiredOnly ? $category->required : false;
        }

        return $map;
    }

    private function javascript(): string
    {
        $nonce = $this->nonce();
        $attributes = ' data-navigate-once'.(is_string($nonce) ? ' nonce="'.e($nonce).'"' : '');

        if (config('cookie-consent.assets.javascript') === 'file') {
            return '<script src="'.e(asset('vendor/cookie-consent/cookie-consent.js')).'"'.$attributes.'></script>';
        }

        $path = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'js'.DIRECTORY_SEPARATOR.'cookie-consent.js';
        $source = is_file($path) ? (string) file_get_contents($path) : '';

        return '<script'.$attributes.'>'.$source.'</script>';
    }

    private function decorate(string $html): string
    {
        if (! str_contains($html, '<script')) {
            return $html;
        }

        $nonce = $this->nonce();

        return (string) preg_replace_callback('/<script\b([^>]*)>/i', function (array $matches) use ($nonce): string {
            $attributes = $matches[1];

            if (! str_contains($attributes, 'data-navigate-once')) {
                $attributes .= ' data-navigate-once';
            }

            if (is_string($nonce) && ! str_contains($attributes, ' nonce=')) {
                $attributes .= ' nonce="'.e($nonce).'"';
            }

            return '<script'.$attributes.'>';
        }, $html);
    }
}
