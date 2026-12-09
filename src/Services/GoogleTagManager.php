<?php

namespace SloukaPetr\CookieConsent\Services;

class GoogleTagManager extends BaseService
{
    public function category(): ?string
    {
        return null;
    }

    public function loadImmediately(): bool
    {
        return ($this->config['load'] ?? 'after_consent') === 'immediate';
    }

    public function name(): string
    {
        return (string) __('cookie-consent::services.google_tag_manager.name');
    }

    public function vendor(): string
    {
        return 'Google';
    }

    public function policyUrl(): ?string
    {
        return 'https://policies.google.com/privacy';
    }

    public function headHtml(array $signals): string
    {
        $id = $this->js($this->id());

        return '<script data-cookie-consent="'.$this->key().'" data-category="optional">(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({"gtm.start":new Date().getTime(),event:"gtm.js"});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!="dataLayer"?"&l="+l:"";j.async=true;j.src="https://www.googletagmanager.com/gtm.js?id="+i+dl;f.parentNode.insertBefore(j,f);})(window,document,"script","dataLayer",'.$id.');</script>';
    }

    public function bodyHtml(): string
    {
        $id = e($this->id());

        return '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id='.$id.'" height="0" width="0" style="display:none;visibility:hidden" title="Google Tag Manager"></iframe></noscript>';
    }
}
