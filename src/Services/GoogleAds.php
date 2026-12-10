<?php

namespace SloukaPetr\CookieConsent\Services;

use SloukaPetr\CookieConsent\CookieDuration;

class GoogleAds extends BaseService
{
    public function category(): ?string
    {
        return 'marketing';
    }

    public function name(): string
    {
        return (string) __('cookie-consent::services.google_ads.name');
    }

    public function vendor(): string
    {
        return 'Google';
    }

    public function policyUrl(): ?string
    {
        return 'https://policies.google.com/privacy';
    }

    public function cookies(): array
    {
        return [
            [
                'name' => '_gcl_au',
                'prefix' => false,
                'duration' => CookieDuration::days(90),
                'description' => (string) __('cookie-consent::services.google_ads.cookies._gcl'),
            ],
            [
                'name' => '_gcl_',
                'prefix' => true,
                'duration' => CookieDuration::days(90),
                'description' => (string) __('cookie-consent::services.google_ads.cookies._gcl'),
            ],
        ];
    }

    public function headHtml(array $signals): string
    {
        $id = rawurlencode($this->id());
        $key = e($this->key());

        return '<script async src="https://www.googletagmanager.com/gtag/js?id='.$id.'" data-cookie-consent="'.$key.'" data-category="marketing"></script>'
            .'<script data-cookie-consent="'.$key.'" data-category="marketing">gtag("js",new Date());gtag("config",'.$this->js($this->id()).');</script>';
    }

    public function trackJs(string $event, array $data): string
    {
        $label = $this->conversions()[$event] ?? null;

        if ($label === null && $event === 'conversion') {
            $fallback = $this->config['conversion_label'] ?? null;
            $label = is_scalar($fallback) && (string) $fallback !== '' ? (string) $fallback : null;
        }

        if ($label === null) {
            return '';
        }

        $payload = ['send_to' => $this->id().'/'.$label];

        foreach (['value', 'currency', 'transaction_id'] as $key) {
            if (array_key_exists($key, $data) && is_scalar($data[$key])) {
                $payload[$key] = $data[$key];
            }
        }

        return 'gtag("event","conversion",'.$this->encode($payload).');';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function encode(array $payload): string
    {
        return (string) json_encode($payload, JSON_THROW_ON_ERROR);
    }
}
