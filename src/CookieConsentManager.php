<?php

namespace SloukaPetr\CookieConsent;

use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use JsonException;
use SloukaPetr\CookieConsent\Rendering\ConsentRenderer;
use SloukaPetr\CookieConsent\Services\Service;
use SloukaPetr\CookieConsent\Services\ServiceCatalog;
use Symfony\Component\HttpFoundation\Cookie as CookieComponent;
use Symfony\Component\HttpFoundation\Response;

class CookieConsentManager
{
    private ?Consent $consent = null;

    private bool $loaded = false;

    /**
     * Cookies the jar cannot queue together: same name, different domain.
     *
     * @var list<CookieComponent>
     */
    private array $extraCookies = [];

    public function __construct(
        private SiteResolver $sites,
        private CategoryRegistry $categories,
        private ServiceCatalog $catalog,
        private ConsentLogger $logger,
    ) {}

    public function site(): ?Site
    {
        return $this->sites->current();
    }

    /**
     * @return list<Category>
     */
    public function categories(): array
    {
        $site = $this->site();

        return $site instanceof Site ? $this->categories->forSite($site) : [];
    }

    public function current(): ?Consent
    {
        if ($this->loaded) {
            return $this->consent;
        }

        $this->loaded = true;
        $site = $this->site();

        if ($site === null) {
            return $this->consent = null;
        }

        $best = null;

        foreach ($this->cookieValues($site->cookie['name']) as $raw) {
            $consent = $this->consentFromRaw($raw, $site);

            if (! $consent instanceof Consent) {
                continue;
            }

            if ($best === null || $consent->givenAt >= $best->givenAt) {
                $best = $consent;
            }
        }

        return $this->consent = $best;
    }

    /**
     * @param  array<string, bool>  $categories
     */
    public function store(string $decision, array $categories): ?Consent
    {
        $site = $this->site();

        if ($site === null) {
            return null;
        }

        $previous = $this->current();
        $consent = Consent::make($site, $decision, $categories, $this->categories);
        $minutes = max(1, (int) ceil(($consent->expiresAt - $consent->givenAt) / 60));

        Cookie::queue($this->cookie(
            $site,
            $site->cookie['name'],
            Crypt::encryptString((string) json_encode($consent->payload())),
            $minutes,
        ));

        foreach ($this->shadowDomains($site) as $domain) {
            $this->extraCookies[] = $this->forget($site, $site->cookie['name'], $domain);
        }

        foreach ($site->legacyCookies as $name) {
            if ($name === $site->cookie['name']) {
                continue;
            }

            foreach ($this->forgetDomains($site) as $domain) {
                $this->extraCookies[] = $this->forget($site, $name, $domain);
            }
        }

        $this->consent = $consent;
        $this->loaded = true;
        $this->expireRevoked($site, $previous, $consent);
        $this->logger->write($previous, $consent, $site);

        return $consent;
    }

    /**
     * @param  Closure(array<string, mixed>): Service  $factory
     */
    public function extend(string $name, Closure $factory): void
    {
        $this->catalog->extend($name, $factory);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function event(string $name, array $data = [], string $category = 'statistics'): void
    {
        $queued = session()->get('cookie-consent.events', []);
        $queued[] = [
            'name' => $name,
            'data' => $data,
            'category' => $category,
        ];
        session()->put('cookie-consent.events', $queued);
    }

    /**
     * @return list<array{name: string, data: array<string, mixed>, category: string}>
     */
    public function pullEvents(): array
    {
        if (! app()->bound('session')) {
            return [];
        }

        try {
            $queued = session()->pull('cookie-consent.events', []);
        } catch (\RuntimeException) {
            return [];
        }

        if (! is_array($queued)) {
            return [];
        }

        $events = [];

        foreach ($queued as $event) {
            if (! is_array($event) || ! is_string($event['name'] ?? null)) {
                continue;
            }

            $events[] = [
                'name' => $event['name'],
                'data' => is_array($event['data'] ?? null) ? $event['data'] : [],
                'category' => is_string($event['category'] ?? null) ? $event['category'] : 'statistics',
            ];
        }

        return $events;
    }

    /**
     * @return list<CookieComponent>
     */
    public function extraCookies(): array
    {
        return $this->extraCookies;
    }

    public function attach(Response $response): void
    {
        foreach ($this->extraCookies as $cookie) {
            $response->headers->setCookie($cookie);
        }

        $this->extraCookies = [];
    }

    private function expireRevoked(Site $site, ?Consent $previous, Consent $consent): void
    {
        if (! $previous instanceof Consent) {
            return;
        }

        $renderer = app(ConsentRenderer::class);

        foreach ($renderer->revokedCookies($previous, $consent) as $cookie) {
            if ($cookie['prefix']) {
                continue;
            }

            foreach ($this->forgetDomains($site) as $domain) {
                $this->extraCookies[] = $this->forget($site, $cookie['name'], $domain);
            }
        }
    }

    private function cookie(Site $site, string $name, string $value, int $minutes): CookieComponent
    {
        return cookie(
            name: $name,
            value: $value,
            minutes: $minutes,
            path: '/',
            domain: $site->cookie['domain'],
            secure: $site->cookie['secure'],
            httpOnly: true,
            raw: false,
            sameSite: $site->cookie['same_site'],
        );
    }

    private function consentFromRaw(string $raw, Site $site): ?Consent
    {
        try {
            $json = Crypt::decryptString($raw);
            $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return null;
        }

        if (! is_array($payload)) {
            return null;
        }

        return Consent::fromPayload($payload, $site);
    }

    /**
     * Every value the browser sent for this name. PHP keeps only one of them.
     *
     * @return list<string>
     */
    private function cookieValues(string $name): array
    {
        $header = request()->headers->get('cookie');

        if (! is_string($header) || $header === '') {
            $header = (string) request()->server('HTTP_COOKIE', '');
        }

        $values = [];

        if (preg_match_all('/(?:^|;\\s*)'.preg_quote($name, '/').'=([^;]*)/', $header, $matches) > 0) {
            foreach ($matches[1] as $value) {
                $decoded = rawurldecode(trim($value, " \t\""));

                if ($decoded !== '') {
                    $values[] = $decoded;
                }
            }
        }

        $single = request()->cookie($name);

        if (is_string($single) && $single !== '' && ! in_array($single, $values, true)) {
            $values[] = $single;
        }

        return $values;
    }

    /**
     * @return list<string|null>
     */
    private function forgetDomains(Site $site): array
    {
        return array_merge([$this->storedDomain($site)], $this->shadowDomains($site));
    }

    /**
     * Domains where an older copy of the consent cookie must be removed.
     * The domain of the cookie being stored is not included.
     *
     * @return list<string|null>
     */
    private function shadowDomains(Site $site): array
    {
        $stored = $this->storedDomain($site);
        $host = strtolower(request()->getHost());
        $candidates = [];

        if ($stored !== null) {
            $candidates[] = null;
        }

        if ($host !== '') {
            $candidates[] = $host;
            $parts = array_values(array_filter(explode('.', $host), fn (string $part): bool => $part !== ''));

            if (count($parts) >= 2) {
                $candidates[] = '.'.implode('.', array_slice($parts, -2));
            }
        }

        $configured = $site->cookie['domain'] ?? null;

        if (is_string($configured) && $configured !== '') {
            $candidates[] = $configured;
        }

        $unique = [];

        foreach ($candidates as $domain) {
            if ($this->sameDomain($domain, $stored)) {
                continue;
            }

            $unique[$domain ?? "\0"] = $domain;
        }

        return array_values($unique);
    }

    private function storedDomain(Site $site): ?string
    {
        $domain = $site->cookie['domain'] ?? null;

        if (! is_string($domain) || $domain === '') {
            $domain = config('session.domain');
        }

        return is_string($domain) && $domain !== '' ? $domain : null;
    }

    private function sameDomain(?string $left, ?string $right): bool
    {
        if ($left === null || $right === null) {
            return $left === $right;
        }

        return strtolower($left) === strtolower($right);
    }

    private function forget(Site $site, string $name, ?string $domain): CookieComponent
    {
        return CookieComponent::create(
            name: $name,
            value: '',
            expire: 1,
            path: '/',
            domain: $domain,
            secure: $this->secure($site),
            httpOnly: true,
            raw: false,
            sameSite: $site->cookie['same_site'],
        );
    }

    private function secure(Site $site): bool
    {
        $secure = $site->cookie['secure'] ?? null;

        if (is_bool($secure)) {
            return $secure;
        }

        $session = config('session.secure');

        if (is_bool($session)) {
            return $session;
        }

        return request()->isSecure();
    }
}
