<?php

namespace SloukaPetr\CookieConsent\Services;

use SloukaPetr\CookieConsent\CookieDuration;

class GoogleAnalytics extends BaseService
{
    public function category(): ?string
    {
        return 'statistics';
    }

    public function name(): string
    {
        return (string) __('cookie-consent::services.google_analytics.name');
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
            $this->cookie('_ga', false, CookieDuration::years(2), 'ga'),
            $this->cookie('_ga_', true, CookieDuration::years(2), 'ga_prefix'),
        ];
    }

    public function headHtml(array $signals): string
    {
        $id = rawurlencode($this->id());
        $key = e($this->key());

        return '<script async src="https://www.googletagmanager.com/gtag/js?id='.$id.'" data-cookie-consent="'.$key.'" data-category="statistics"></script>'
            .'<script data-cookie-consent="'.$key.'" data-category="statistics">gtag("js",new Date());gtag("config",'.$this->js($this->id()).');</script>';
    }

    /**
     * @return array{name: string, prefix: bool, duration: string, description: string}
     */
    private function cookie(string $name, bool $prefix, string $duration, string $translation): array
    {
        return [
            'name' => $name,
            'prefix' => $prefix,
            'duration' => $duration,
            'description' => (string) __('cookie-consent::services.google_analytics.cookies.'.$translation),
        ];
    }
}
