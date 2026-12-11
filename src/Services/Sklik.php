<?php

namespace SloukaPetr\CookieConsent\Services;

use SloukaPetr\CookieConsent\CookieDuration;

class Sklik extends BaseService
{
    /**
     * Fields sul.js hashes itself. They must not travel inside SEM('track').
     *
     * @var list<string>
     */
    public const USER_DATA = ['em', 'ph', 'fn', 'ln', 'ge', 'db', 'ct', 'zp', 'sr', 'country'];

    public function category(): ?string
    {
        return 'marketing';
    }

    public function loadImmediately(): bool
    {
        return ($this->config['load'] ?? 'after_consent') === 'always';
    }

    public function name(): string
    {
        return (string) __('cookie-consent::services.sklik.name');
    }

    public function vendor(): string
    {
        return 'Seznam';
    }

    public function policyUrl(): ?string
    {
        return 'https://o-seznam.cz/pravni-informace/ochrana-udaju/';
    }

    public function cookies(): array
    {
        return [
            $this->cookie('sid'),
            $this->cookie('udid'),
        ];
    }

    public function headHtml(array $signals): string
    {
        $key = e($this->key());
        $src = 'https://l.seznam.cz/sul.js?id='.rawurlencode($this->id());

        return '<script async src="'.$src.'" data-cookie-consent="'.$key.'" data-category="marketing"></script>'
            .'<script data-cookie-consent="'.$key.'" data-category="marketing">if(typeof window.SEM==="function"){'.$this->consentJs($signals).'SEM("track","PageView");}</script>';
    }

    public function grantJs(array $signals): string
    {
        return $this->consentJs($signals);
    }

    public function revokeJs(array $signals): string
    {
        return $this->consentJs($signals);
    }

    public function trackJs(string $event, array $data): string
    {
        $name = $this->events()[$event] ?? null;

        if ($name === null) {
            return '';
        }

        $user = $this->only($data, self::USER_DATA);
        $track = array_diff_key($data, array_flip(self::USER_DATA));
        $js = '';

        if ($user !== []) {
            $js .= 'SEM("updateUserData",'.json_encode($user, JSON_THROW_ON_ERROR).');';
        }

        return $js.'SEM("track",'.$this->js($name).','.json_encode($track, JSON_THROW_ON_ERROR).');';
    }

    /**
     * @param  array<string, string>  $signals
     */
    private function consentJs(array $signals): string
    {
        return 'SEM("updateConsent",'.json_encode(['consent_mode' => $signals], JSON_THROW_ON_ERROR).');';
    }

    /**
     * @return array{name: string, prefix: bool, duration: string, description: string}
     */
    private function cookie(string $name): array
    {
        return [
            'name' => $name,
            'prefix' => false,
            'duration' => CookieDuration::months(13),
            'description' => (string) __('cookie-consent::services.sklik.cookies.'.$name),
        ];
    }
}
