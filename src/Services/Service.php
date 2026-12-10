<?php

namespace SloukaPetr\CookieConsent\Services;

interface Service
{
    public function key(): string;

    public function id(): string;

    public function enabled(): bool;

    /**
     * Null means the service waits for any optional category (Google Tag Manager).
     */
    public function category(): ?string;

    public function loadImmediately(): bool;

    /**
     * @return list<array{name: string, prefix: bool, duration: string, description: string}>
     */
    public function cookies(): array;

    public function name(): string;

    public function description(): string;

    public function vendor(): string;

    public function policyUrl(): ?string;

    /**
     * @param  array<string, string>  $signals
     */
    public function headHtml(array $signals): string;

    public function bodyHtml(): string;

    /**
     * @param  array<string, string>  $signals
     */
    public function grantJs(array $signals): string;

    /**
     * @param  array<string, string>  $signals
     */
    public function revokeJs(array $signals): string;

    /**
     * @param  array<string, mixed>  $data
     */
    public function trackJs(string $event, array $data): string;

    /**
     * @return array<string, string>
     */
    public function events(): array;

    /**
     * @return array<string, string>
     */
    public function conversions(): array;
}
