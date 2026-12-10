<?php

namespace SloukaPetr\CookieConsent\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use SloukaPetr\CookieConsent\Rendering\ConsentRenderer;

class SettingsController
{
    public function __invoke(ConsentRenderer $renderer): Response|View
    {
        $banner = $renderer->banner(force: true);

        if ($banner === '') {
            return response('', 404);
        }

        $layout = config('cookie-consent.settings_layout');

        if (! is_string($layout) || $layout === '') {
            $layout = 'cookie-consent::layouts.settings';
        }

        return view('cookie-consent::settings', [
            'layout' => $layout,
            'banner' => $banner,
            'title' => __('cookie-consent::cookie-consent.settings'),
            'stylesheet' => route('cookie-consent.css'),
        ]);
    }
}
