<?php

namespace SloukaPetr\CookieConsent;

use Illuminate\Support\Str;

readonly class Consent
{
    /**
     * @param  array<string, bool>  $categories
     */
    public function __construct(
        public string $id,
        public int $version,
        public string $decision,
        public array $categories,
        public int $givenAt,
        public int $expiresAt,
    ) {}

    public function isGranted(string $category): bool
    {
        return (bool) ($this->categories[$category] ?? false);
    }

    /**
     * @return array<string, 'denied'|'granted'>
     */
    public function signals(): array
    {
        return ConsentSignals::fromCategories(array_keys(array_filter($this->categories)));
    }

    /**
     * @param  array<string, bool>  $selected
     */
    public static function make(Site $site, string $decision, array $selected, CategoryRegistry $categories): self
    {
        if (! in_array($decision, ['all', 'necessary', 'custom'], true)) {
            throw new \InvalidArgumentException("Unknown consent decision [{$decision}].");
        }

        $map = [];
        $optionalGranted = false;

        foreach ($categories->all() as $category) {
            $granted = $category->required || $decision === 'all' || ($decision === 'custom' && ($selected[$category->key] ?? false));
            $map[$category->key] = $granted;
            $optionalGranted = $optionalGranted || (! $category->required && $granted);
        }

        $givenAt = now()->getTimestamp();
        $days = $optionalGranted ? $site->acceptedDays : $site->rejectedDays;

        return new self(
            id: (string) Str::uuid(),
            version: $site->version,
            decision: $decision,
            categories: $map,
            givenAt: $givenAt,
            expiresAt: $givenAt + ($days * 86400),
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromPayload(array $payload, Site $site): ?self
    {
        $version = $payload['v'] ?? null;
        $expiresAt = $payload['exp'] ?? null;
        $givenAt = $payload['at'] ?? null;
        $id = $payload['id'] ?? null;
        $decision = $payload['decision'] ?? null;
        $categories = $payload['categories'] ?? null;

        if (! is_string($id) || $id === '' || ! is_int($version) || $version !== $site->version) {
            return null;
        }

        if (! is_int($givenAt) || ! is_int($expiresAt) || $expiresAt < now()->getTimestamp()) {
            return null;
        }

        if (! in_array($decision, ['all', 'necessary', 'custom'], true) || ! is_array($categories)) {
            return null;
        }

        $map = [];

        foreach ($categories as $key => $granted) {
            if (is_string($key)) {
                $map[$key] = (bool) $granted;
            }
        }

        return new self($id, $version, $decision, $map, $givenAt, $expiresAt);
    }

    /**
     * @return array{id: string, v: int, decision: string, categories: array<string, bool>, at: int, exp: int}
     */
    public function payload(): array
    {
        return [
            'id' => $this->id,
            'v' => $this->version,
            'decision' => $this->decision,
            'categories' => $this->categories,
            'at' => $this->givenAt,
            'exp' => $this->expiresAt,
        ];
    }
}
