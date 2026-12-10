<?php

namespace SloukaPetr\CookieConsent\Services;

use SloukaPetr\CookieConsent\CookieDuration;

class MetaPixel extends BaseService
{
    public function category(): ?string
    {
        return 'marketing';
    }

    public function name(): string
    {
        return (string) __('cookie-consent::services.meta_pixel.name');
    }

    public function vendor(): string
    {
        return 'Meta';
    }

    public function policyUrl(): ?string
    {
        return 'https://www.facebook.com/privacy/policy/';
    }

    public function cookies(): array
    {
        return [
            $this->cookie('_fbp', CookieDuration::days(90)),
            $this->cookie('_fbc', CookieDuration::days(90)),
        ];
    }

    public function headHtml(array $signals): string
    {
        $key = e($this->key());
        $granted = ($signals['ad_storage'] ?? 'denied') === 'granted';
        $after = $granted ? 'fbq("consent","grant");fbq("track","PageView");' : '';

        return '<script data-cookie-consent="'.$key.'" data-category="marketing">!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version="2.0";n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,"script","https://connect.facebook.net/en_US/fbevents.js");fbq("consent","revoke");fbq("init",'.$this->js($this->id()).');'.$after.'</script>';
    }

    public function grantJs(array $signals): string
    {
        return 'fbq("consent","grant");fbq("track","PageView");';
    }

    public function revokeJs(array $signals): string
    {
        return 'fbq("consent","revoke");';
    }

    public function trackJs(string $event, array $data): string
    {
        $name = $this->events()[$event] ?? null;

        if ($name === null) {
            return '';
        }

        return 'fbq("track",'.$this->js($name).','.json_encode($data, JSON_THROW_ON_ERROR).');';
    }

    /**
     * @return array{name: string, prefix: bool, duration: string, description: string}
     */
    private function cookie(string $name, string $duration): array
    {
        return [
            'name' => $name,
            'prefix' => false,
            'duration' => $duration,
            'description' => (string) __('cookie-consent::services.meta_pixel.cookies.'.$name),
        ];
    }
}
