<?php

namespace SloukaPetr\CookieConsent;

use Illuminate\Support\Facades\Route;

/**
 * One website served by the application.
 */
readonly class Site
{
    /**
     * @param  list<string>  $hosts
     * @param  array<string, mixed>|string|null  $policy
     * @param  array{name: string, domain: ?string, secure: ?bool, same_site: string}  $cookie
     * @param  array<string, array<string, mixed>>  $services
     * @param  list<string>  $categories
     * @param  list<string>  $legacyCookies
     */
    public function __construct(
        public string $key,
        public array $hosts,
        public int $version,
        public array|string|null $policy,
        public array $cookie,
        public array $services,
        public array $categories,
        public int $acceptedDays = 365,
        public int $rejectedDays = 180,
        public array $legacyCookies = [],
        public string $name = '',
        public bool $adsDataRedaction = false,
        public bool $urlPassthrough = false,
    ) {}

    public function isCatchAll(): bool
    {
        return in_array('*', $this->hosts, true);
    }

    public function matches(string $host): bool
    {
        $host = strtolower(trim($host));

        foreach ($this->hosts as $pattern) {
            if ($pattern !== '*' && str($host)->is($pattern)) {
                return true;
            }
        }

        return $this->isCatchAll();
    }

    /**
     * A route name, an absolute URL, or null when the site has no policy.
     */
    public function policyUrl(): ?string
    {
        $policy = $this->policyForLocale();

        if ($policy === null) {
            return null;
        }

        return Route::has($policy) ? route($policy) : $policy;
    }

    private function policyForLocale(): ?string
    {
        $policy = $this->policy;

        if (is_array($policy)) {
            $chosen = $policy[app()->getLocale()]
                ?? $policy[app()->getFallbackLocale()]
                ?? collect($policy)->first(fn (mixed $value): bool => is_string($value) && $value !== '');

            $policy = is_string($chosen) ? $chosen : null;
        }

        if (! is_string($policy) || $policy === '') {
            return null;
        }

        return $policy;
    }
}
