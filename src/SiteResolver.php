<?php

namespace SloukaPetr\CookieConsent;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class SiteResolver
{
    private ?Site $current = null;

    private bool $resolved = false;

    private bool $warnedAboutCatchAll = false;

    public function __construct(private Repository $config) {}

    /**
     * @return array<string, Site>
     */
    public function all(): array
    {
        $sites = [];
        $defaults = (array) $this->config->get('cookie-consent.cookie', []);

        foreach ((array) $this->config->get('cookie-consent.sites', []) as $key => $definition) {
            $sites[(string) $key] = $this->make((string) $key, (array) $definition, $defaults);
        }

        return $sites;
    }

    public function forHost(string $host): ?Site
    {
        $host = strtolower(trim($host));
        $sites = array_values($this->all());
        $this->warnWhenCatchAllIsNotLast($sites);

        $catchAll = null;

        foreach ($sites as $site) {
            if ($site->isCatchAll()) {
                $catchAll ??= $site;

                if ($this->matchesSpecificHost($site, $host)) {
                    return $site;
                }

                continue;
            }

            if ($site->matches($host)) {
                return $site;
            }
        }

        return $catchAll;
    }

    public function forget(): void
    {
        $this->current = null;
        $this->resolved = false;
    }

    public function current(?Request $request = null): ?Site
    {
        if ($this->resolved) {
            return $this->current;
        }

        $request ??= app()->bound('request') ? request() : null;

        $this->current = $request instanceof Request ? $this->forHost($request->getHost()) : null;
        $this->resolved = true;

        return $this->current;
    }

    /**
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $cookieDefaults
     */
    private function make(string $key, array $definition, array $cookieDefaults): Site
    {
        $name = $definition['cookie']['name'] ?? null;

        return new Site(
            key: $key,
            hosts: $this->hosts($definition),
            version: (int) ($definition['consent_version'] ?? 1),
            policy: $this->policy($definition),
            cookie: [
                'name' => is_string($name) && $name !== ''
                    ? $name
                    : (is_string($cookieDefaults['name'] ?? null) && $cookieDefaults['name'] !== ''
                        ? $cookieDefaults['name']
                        : str($key)->slug('_')->value().'_cookie_consent'),
                'domain' => $definition['cookie']['domain'] ?? ($cookieDefaults['domain'] ?? null),
                'secure' => $definition['cookie']['secure'] ?? ($cookieDefaults['secure'] ?? null),
                'same_site' => (string) ($definition['cookie']['same_site'] ?? ($cookieDefaults['same_site'] ?? 'lax')),
            ],
            services: array_filter((array) ($definition['services'] ?? []), is_array(...)),
            categories: array_values(array_filter(
                (array) ($definition['categories'] ?? []),
                is_string(...),
            )),
            acceptedDays: (int) ($definition['lifetime']['accepted_days'] ?? 365),
            rejectedDays: (int) ($definition['lifetime']['rejected_days'] ?? 180),
            legacyCookies: array_values(array_filter(
                (array) ($definition['legacy_cookies'] ?? []),
                is_string(...),
            )),
            name: is_string($definition['name'] ?? null) ? $definition['name'] : '',
            adsDataRedaction: (bool) ($definition['ads_data_redaction'] ?? false),
            urlPassthrough: (bool) ($definition['url_passthrough'] ?? false),
            policyLabel: $this->policyLabel($definition),
        );
    }

    /**
     * @param  array<string, mixed>  $definition
     * @return list<string>
     */
    private function hosts(array $definition): array
    {
        $hosts = $definition['hosts'] ?? [];

        return collect(is_array($hosts) ? $hosts : [$hosts])
            ->flatMap(function (mixed $host): array {
                if (! is_string($host)) {
                    return [];
                }

                if (str_starts_with($host, '@')) {
                    $value = $this->config->get(substr($host, 1));

                    return is_array($value) ? Arr::flatten($value) : [$value];
                }

                return [$host];
            })
            ->map(fn (mixed $host): ?string => is_string($host) ? $this->normalizeHost($host) : null)
            ->filter(fn (?string $host): bool => is_string($host) && $host !== '')
            ->unique()
            ->values()
            ->all();
    }

    private function normalizeHost(string $host): ?string
    {
        $host = strtolower(trim($host));

        if (str_contains($host, '://')) {
            $parsed = parse_url($host, PHP_URL_HOST);

            return is_string($parsed) && $parsed !== '' ? strtolower($parsed) : null;
        }

        return $host;
    }

    /**
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>|string|null
     */
    private function policy(array $definition): array|string|null
    {
        $policy = $definition['policy'] ?? null;

        if (is_string($policy) || is_array($policy)) {
            return $policy;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>|string|null
     */
    private function policyLabel(array $definition): array|string|null
    {
        $label = $definition['policy_label'] ?? null;

        if (is_string($label) || is_array($label)) {
            return $label;
        }

        return null;
    }

    private function matchesSpecificHost(Site $site, string $host): bool
    {
        foreach ($site->hosts as $pattern) {
            if ($pattern !== '*' && str($host)->is($pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<Site>  $sites
     */
    private function warnWhenCatchAllIsNotLast(array $sites): void
    {
        if ($this->warnedAboutCatchAll || $sites === []) {
            return;
        }

        $last = array_key_last($sites);

        foreach ($sites as $index => $site) {
            if ($site->isCatchAll() && $index !== $last) {
                Log::warning('Cookie consent catch-all site ['.$site->key.'] is not last. Later sites are still matched first.');
                $this->warnedAboutCatchAll = true;

                return;
            }
        }
    }
}
