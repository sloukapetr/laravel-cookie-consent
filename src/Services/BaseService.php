<?php

namespace SloukaPetr\CookieConsent\Services;

abstract class BaseService implements Service
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(protected string $key, protected array $config) {}

    public function key(): string
    {
        return $this->key;
    }

    public function id(): string
    {
        $id = $this->config['sem_id'] ?? $this->config['id'] ?? '';

        return is_scalar($id) ? trim((string) $id) : '';
    }

    public function enabled(): bool
    {
        return $this->id() !== '';
    }

    public function category(): ?string
    {
        $category = $this->config['category'] ?? null;

        return is_string($category) && $category !== '' ? $category : null;
    }

    public function loadImmediately(): bool
    {
        return ($this->config['load'] ?? null) === 'immediate';
    }

    public function cookies(): array
    {
        return [];
    }

    public function name(): string
    {
        return $this->key;
    }

    public function description(): string
    {
        $description = $this->config['description'] ?? null;

        return is_string($description) ? $description : '';
    }

    public function vendor(): string
    {
        return '';
    }

    public function policyUrl(): ?string
    {
        return null;
    }

    public function headHtml(array $signals): string
    {
        return '';
    }

    public function bodyHtml(): string
    {
        return '';
    }

    public function grantJs(array $signals): string
    {
        return '';
    }

    public function revokeJs(array $signals): string
    {
        return '';
    }

    public function trackJs(string $event, array $data): string
    {
        return '';
    }

    public function events(): array
    {
        return $this->stringMap('events');
    }

    public function conversions(): array
    {
        return $this->stringMap('conversions');
    }

    /**
     * @return array<string, string>
     */
    protected function stringMap(string $key): array
    {
        $map = [];

        foreach ((array) ($this->config[$key] ?? []) as $name => $value) {
            if (is_string($name) && is_scalar($value) && (string) $value !== '') {
                $map[$name] = (string) $value;
            }
        }

        return $map;
    }

    protected function js(string $value): string
    {
        return (string) json_encode($value, JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    protected function only(array $data, array $keys): array
    {
        $picked = [];

        foreach ($keys as $key) {
            if (array_key_exists($key, $data) && is_scalar($data[$key])) {
                $picked[$key] = $data[$key];
            }
        }

        return $picked;
    }
}
