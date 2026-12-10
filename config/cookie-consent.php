<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Consent cookie
    |--------------------------------------------------------------------------
    |
    | Defaults for the encrypted cookie that stores a visitor's choice.
    | A site may override the name and domain. The package encrypts the
    | payload itself and excludes this cookie from EncryptCookies.
    |
    */

    'cookie' => [
        'name' => 'cookie_consent',
        'domain' => null,
        'secure' => null,
        'same_site' => 'lax',
    ],

    /*
    |--------------------------------------------------------------------------
    | Sites
    |--------------------------------------------------------------------------
    |
    | One application may serve several sites. The first host match wins, so
    | keep a catch-all ("*") last. Hosts may be exact, a wildcard
    | ("*.example.test") or a reference to another config value ("@app.url").
    | When nothing matches, the package renders no banner and no tags.
    |
    | IDs belong in the environment of the application. An empty id disables
    | that service on the site. policy_label overrides the policy link text.
    |
    */

    'sites' => [

        'example' => [
            'hosts' => ['example.test', '*.example.test'],
            'name' => 'Example',
            'consent_version' => 1,
            'policy' => null,
            'policy_label' => null,
            'legacy_cookies' => [],
            'ads_data_redaction' => false,
            'url_passthrough' => false,
            'lifetime' => [
                'accepted_days' => 365,
                'rejected_days' => 180,
            ],
            'cookie' => [
                'name' => null,
                'domain' => null,
            ],
            'services' => [
                'google_tag_manager' => [
                    'id' => env('COOKIE_CONSENT_GTM_ID'),
                    'load' => 'after_consent',
                ],
                'google_analytics' => [
                    'id' => env('COOKIE_CONSENT_GA_ID'),
                    'category' => 'statistics',
                ],
                'google_ads' => [
                    'id' => env('COOKIE_CONSENT_ADS_ID'),
                    'category' => 'marketing',
                ],
                'meta_pixel' => [
                    'id' => env('COOKIE_CONSENT_META_PIXEL_ID'),
                    'category' => 'marketing',
                ],
                'sklik' => [
                    'sem_id' => env('COOKIE_CONSENT_SKLIK_SEM_ID'),
                    'category' => 'marketing',
                    'load' => 'after_consent',
                ],
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Categories
    |--------------------------------------------------------------------------
    |
    | Keys are stable and ordered. Copy lives in the translation files.
    | A signal is granted when at least one accepted category lists it.
    | Necessary is always accepted.
    |
    */

    'categories' => [
        'necessary' => [
            'required' => true,
            'signals' => [
                'security_storage',
            ],
        ],
        'preferences' => [
            'required' => false,
            'signals' => [
                'functionality_storage',
                'personalization_storage',
            ],
        ],
        'statistics' => [
            'required' => false,
            'signals' => [
                'analytics_storage',
            ],
        ],
        'marketing' => [
            'required' => false,
            'signals' => [
                'ad_storage',
                'ad_user_data',
                'ad_personalization',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Consent Mode
    |--------------------------------------------------------------------------
    |
    | Defaults are written before any measurement tag. wait_for_update is
    | milliseconds. Per-site ads_data_redaction and url_passthrough stay off
    | unless that site opts in.
    |
    */

    'consent_mode' => [
        'enabled' => true,
        'defaults' => [
            'ad_storage' => 'denied',
            'ad_user_data' => 'denied',
            'ad_personalization' => 'denied',
            'analytics_storage' => 'denied',
            'functionality_storage' => 'denied',
            'personalization_storage' => 'denied',
            'security_storage' => 'granted',
        ],
        'wait_for_update' => 500,
    ],

    /*
    |--------------------------------------------------------------------------
    | Services
    |--------------------------------------------------------------------------
    |
    | Built-in drivers are part of the package. Applications add their own
    | with CookieConsent::extend(). Site entries above turn a driver on.
    |
    */

    'services' => [],

    'events' => [
        'data_layer' => 'cookie_consent_update',
    ],

    /*
    |--------------------------------------------------------------------------
    | Consent log
    |--------------------------------------------------------------------------
    |
    | Off by default. retention_days is what cookie-consent:prune keeps.
    | ip: none, anonymized or full.
    |
    */

    'log' => [
        'enabled' => false,
        'connection' => null,
        'table' => 'cookie_consent_logs',
        'retention_days' => 365,
        'ip' => 'anonymized',
        'user_agent' => false,
        'user_id' => true,
    ],

    'banner' => [
        'show_empty_categories' => false,
        'theme' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Necessary cookies
    |--------------------------------------------------------------------------
    |
    | auto lists the consent cookie, the Laravel session cookie and
    | XSRF-TOKEN under Necessary. Site services are listed as well.
    | Set auto to false to show only the services configured on the site.
    |
    */

    'necessary_cookies' => [
        'auto' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP and assets
    |--------------------------------------------------------------------------
    |
    | javascript: "inline" prints the script in the page, "file" links the
    | published file at public/vendor/cookie-consent/cookie-consent.js.
    |
    | settings_layout wraps GET /cookie-consent. The default is a plain page
    | with a title and the package stylesheet. Another layout should
    | @yield('content'), which is where the bar is printed.
    |
    | policy_label on a site replaces the policy link text. Use a string or
    | a locale map. Null keeps the translation.
    |
    */

    'settings_layout' => 'cookie-consent::layouts.settings',

    'route' => [
        'middleware' => ['web'],
        'prefix' => '',
    ],

    'assets' => [
        'javascript' => 'inline',
    ],

    /*
    |--------------------------------------------------------------------------
    | Content-Security-Policy
    |--------------------------------------------------------------------------
    |
    | Null uses the nonce resolver from the application when one is set
    | (for example Vite::cspNonce()). A string is used as the nonce.
    |
    */

    'csp_nonce' => null,

];
