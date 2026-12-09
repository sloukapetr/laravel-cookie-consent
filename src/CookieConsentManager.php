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

class CookieConsentManager
{
    private ?Consent $consent = null;

    private bool $loaded = false;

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

        $raw = request()->cookie($site->cookie['name']);

        if (! is_string($raw) || $raw === '') {
            return $this->consent = null;
        }

        try {
            $json = Crypt::decryptString($raw);
            $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return $this->consent = null;
        }

        if (! is_array($payload)) {
            return $this->consent = null;
        }

        return $this->consent = Consent::fromPayload($payload, $site);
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

        foreach ($site->legacyCookies as $name) {
            if ($name === $site->cookie['name']) {
                continue;
            }

            Cookie::queue(Cookie::forget($name, '/', $site->cookie['domain']));
        }

        $this->consent = $consent;
        $this->loaded = true;
        $this->expireRevoked($previous, $consent);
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

    private function expireRevoked(?Consent $previous, Consent $consent): void
    {
        if (! $previous instanceof Consent) {
            return;
        }

        $renderer = app(ConsentRenderer::class);

        foreach ($renderer->revokedCookies($previous, $consent) as $cookie) {
            if ($cookie['prefix']) {
                continue;
            }

            foreach ($cookie['domains'] as $domain) {
                Cookie::queue(Cookie::forget($cookie['name'], '/', $domain));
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
}
