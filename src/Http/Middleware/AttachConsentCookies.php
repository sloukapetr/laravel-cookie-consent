<?php

namespace SloukaPetr\CookieConsent\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use SloukaPetr\CookieConsent\CookieConsentManager;
use Symfony\Component\HttpFoundation\Response;

class AttachConsentCookies
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        app(CookieConsentManager::class)->attach($response);

        return $response;
    }
}
