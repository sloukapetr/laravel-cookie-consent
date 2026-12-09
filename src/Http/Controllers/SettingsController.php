<?php

namespace SloukaPetr\CookieConsent\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use SloukaPetr\CookieConsent\Rendering\ConsentRenderer;

class SettingsController
{
    public function __invoke(ConsentRenderer $renderer): Response|View
    {
        $html = $renderer->banner(force: true);

        if ($html === '') {
            return response('', 404);
        }

        return response($html);
    }
}
