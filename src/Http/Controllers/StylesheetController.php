<?php

namespace SloukaPetr\CookieConsent\Http\Controllers;

use Illuminate\Http\Response;

class StylesheetController
{
    public function __invoke(): Response
    {
        $path = dirname(__DIR__, 3).DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'css'.DIRECTORY_SEPARATOR.'cookie-consent.css';

        if (! is_file($path)) {
            return response('', 404);
        }

        return response((string) file_get_contents($path), 200, [
            'Content-Type' => 'text/css; charset=UTF-8',
        ]);
    }
}
