<?php

namespace SloukaPetr\CookieConsent;

class NecessaryCookies
{
    /**
     * Cookies Laravel sets on every visit, listed under Necessary.
     *
     * @return list<array{name: string, duration: string, description: string}>
     */
    public function forSite(Site $site): array
    {
        if (! config('cookie-consent.necessary_cookies.auto', true)) {
            return [];
        }

        $session = $this->sessionDuration();
        $cookies = [
            [
                'name' => $site->cookie['name'],
                'duration' => CookieDuration::consent($site->acceptedDays, $site->rejectedDays),
                'description' => (string) __('cookie-consent::cookie-consent.necessary.consent'),
            ],
            [
                'name' => $this->sessionName(),
                'duration' => $session,
                'description' => (string) __('cookie-consent::cookie-consent.necessary.session'),
            ],
            [
                'name' => 'XSRF-TOKEN',
                'duration' => $session,
                'description' => (string) __('cookie-consent::cookie-consent.necessary.xsrf'),
            ],
        ];

        $listed = [];
        $unique = [];

        foreach ($cookies as $cookie) {
            if ($cookie['name'] === '' || isset($listed[$cookie['name']])) {
                continue;
            }

            $listed[$cookie['name']] = true;
            $unique[] = $cookie;
        }

        return $unique;
    }

    private function sessionName(): string
    {
        $name = config('session.cookie');

        return is_string($name) ? trim($name) : '';
    }

    private function sessionDuration(): string
    {
        $expireOnClose = config('session.expire_on_close');

        if ($expireOnClose === true || $expireOnClose === 1 || $expireOnClose === '1' || $expireOnClose === 'true') {
            return CookieDuration::untilBrowserCloses();
        }

        return CookieDuration::fromMinutes((int) config('session.lifetime', 120));
    }
}
