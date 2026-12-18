# Laravel Cookie Consent

Cookie consent for Laravel 13. One application can serve several sites. From the request host and the visitor's choice, the package decides which measurement tags may run and prints [Google Consent Mode](https://developers.google.com/tag-platform/security/guides/consent) before them.

Version 2 is a new major release. Coming from 1.x, read [UPGRADE.md](UPGRADE.md). Changes are listed in [CHANGELOG.md](CHANGELOG.md).

The package does not implement the Meta Conversions API, the Meta Marketing API or the Sklik API. It never adds an email address, a phone number or a postal address on its own. If an application puts those values into an event, that is the application's decision.

## Contents

- [Requirements](#requirements)
- [Install](#install)
- [Layout](#layout)
- [Sites](#sites)
- [Categories and Consent Mode](#categories-and-consent-mode)
- [Services](#services)
- [Your own service](#your-own-service)
- [Events](#events)
- [JavaScript](#javascript)
- [Consent log](#consent-log)
- [Banner](#banner)
- [Content Security Policy](#content-security-policy)
- [Translations](#translations)
- [License](#license)

## Requirements

- PHP 8.5
- Laravel 13

Livewire is optional. Without it, the banner is a normal form and works with JavaScript turned off.

## Install

```bash
composer require sloukapetr/laravel-cookie-consent
php artisan vendor:publish --tag=cookie-consent-config
php artisan vendor:publish --tag=cookie-consent-assets
php artisan vendor:publish --tag=cookie-consent-migrations
php artisan migrate
```

Publish the views or the translations only when you want to change the text or the markup:

```bash
php artisan vendor:publish --tag=cookie-consent-views
php artisan vendor:publish --tag=cookie-consent-lang
```

The stylesheet is published into `public/vendor/cookie-consent/cookie-consent.css`. Link it once in the layout.

## Layout

Put `@cookieConsentHead` in `<head>`, before any measurement tag you write yourself. Put `@cookieConsentBanner` at the end of `<body>`.

```blade
<head>
    <link rel="stylesheet" href="{{ asset('vendor/cookie-consent/cookie-consent.css') }}">
    @cookieConsentHead
</head>
<body>
    @cookieConsentBanner
</body>
```

`@cookieConsentHead` prints the Consent Mode default and, when the choice allows it, the service tags. `@cookieConsentBanner` prints the bar, then the JSON config and the script. After a choice is stored the bar stays in the page with the `hidden` attribute, so a later click can open it in place. When the host matches no site, both directives print nothing.

To open the bar again later:

```blade
<x-cookie-consent::settings-link>Cookie settings</x-cookie-consent::settings-link>
```

With JavaScript the link opens the bar where it already sits, including the expanded settings. Without JavaScript it goes to `GET /cookie-consent`, which shows the same form. That page uses `settings_layout` (by default a plain document with a title and the package stylesheet at `GET /cookie-consent.css`). Point the key at your own layout when the fallback should use the site chrome. The layout receives the bar through `@yield('content')`. `POST /cookie-consent` stores the choice (`accept_all`, `reject_all` or `save`) and is limited to 30 requests a minute per IP. A normal form post redirects back. A request that asks for JSON gets the new decision, the signals, the scripts to insert and the cookies to delete.

When Livewire is installed you can render `<livewire:cookie-consent />` instead of `@cookieConsentBanner`. Use one of them, not both. The component stores the choice through the same action and dispatches `cookie-consent-stored`.

## Sites

The first matching host wins. Keep a catch-all (`*`) last. A host can be exact, a wildcard (`*.example.test` does not match `example.test`) or a reference to another config value (`@app.url`). When nothing matches, there is no bar and there are no tags.

```php
'sites' => [
    'example' => [
        'hosts' => ['example.test'],
        'name' => 'Example',
        'consent_version' => 1,
        'policy' => 'https://example.test/cookies',
        'policy_label' => null,
        'legacy_cookies' => [],
        'ads_data_redaction' => false,
        'url_passthrough' => false,
        'lifetime' => [
            'accepted_days' => 365,
            'rejected_days' => 180,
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
        ],
    ],
    'shop' => [
        'hosts' => ['shop.example.test'],
        'name' => 'Example shop',
        'consent_version' => 1,
        'policy' => 'https://shop.example.test/cookies',
        'services' => [
            'google_ads' => [
                'id' => env('COOKIE_CONSENT_ADS_ID'),
                'category' => 'marketing',
                'conversions' => [
                    'purchase' => env('COOKIE_CONSENT_ADS_PURCHASE_LABEL'),
                ],
            ],
            'meta_pixel' => [
                'id' => env('COOKIE_CONSENT_META_PIXEL_ID'),
                'category' => 'marketing',
                'events' => [
                    'purchase' => 'Purchase',
                ],
            ],
            'sklik' => [
                'sem_id' => env('COOKIE_CONSENT_SKLIK_SEM_ID'),
                'category' => 'marketing',
                'load' => 'after_consent',
                'events' => [
                    'purchase' => 'purchase',
                ],
            ],
        ],
    ],
],
```

`policy` may be a route name, an absolute URL, or a map of locales. The current locale is used first, then the fallback locale, then the first non-empty value. `policy_label` is the link text, as a string or the same kind of locale map. An empty value uses the translation. `name` is the site name in the banner title.

`consent_version` is an integer. Raising it shows the bar again, because the stored choice no longer matches. `legacy_cookies` lists cookie names that are deleted whenever a new choice is stored.

The choice is one encrypted cookie, `cookie_consent` unless the site sets another name. Laravel's `EncryptCookies` middleware leaves that cookie alone, because the package encrypts the payload itself. Inside it are an id, the version, the decision (`all`, `necessary` or `custom`), the categories and the expiry. A choice that enables an optional category lasts `lifetime.accepted_days` (365). A refusal lasts `lifetime.rejected_days` (180). Necessary cookies cannot be turned off. A damaged cookie, a wrong version or a past expiry means there is no choice and the bar is shown again.

## Necessary cookies

`necessary_cookies.auto` defaults to true. The Necessary category then lists three cookies in front of the site's own services:

| Cookie | Name | Lifetime shown |
|---|---|---|
| Consent | `sites.*.cookie.name`, otherwise `cookie.name` | `lifetime.accepted_days` and `lifetime.rejected_days`. 365 and 366 days are shown as 12 months. A multiple of 30 days is shown as months. When they differ, Czech reads `12 měsíců, při odmítnutí 6 měsíců` and English reads `12 months, 6 months if rejected`. |
| Session | `session.cookie` | `session.lifetime` (minutes), as whole days, then whole hours, then minutes. `120` is `2 hours`. `session.expire_on_close` shows `until the browser closes`. |
| CSRF | `XSRF-TOKEN` | The same lifetime as the session cookie. |

Set `necessary_cookies.auto` to false to list only the services configured on the site. These three cookies are never deleted when a category is revoked.

A service may still describe a cookie with English units (`400 days`, `2 hours`, `12 months`, `2 years`). The bar translates that text for `cs` and `en`. Czech uses `400 dní`, `2 hodiny`, `12 měsíců` and `do zavření prohlížeče`. A duration that is already translated is left as it is.

## Categories and Consent Mode

Default categories:

| Category | Signals |
|---|---|
| necessary (always on) | `security_storage` |
| preferences | `functionality_storage`, `personalization_storage` |
| statistics | `analytics_storage` |
| marketing | `ad_storage`, `ad_user_data`, `ad_personalization` |

A signal is granted when at least one accepted category lists it. Before a choice, every signal except `security_storage` is denied. Google does not remember the update, so a page with a valid choice prints `gtag('consent', 'update', …)` again. An unknown signal name in the config throws.

This is Consent Mode v2. It is not an account and it is not an API. `ad_user_data` and `ad_personalization` are required for Google to accept ads measurement in the EEA.

`wait_for_update` defaults to 500 milliseconds. `ads_data_redaction` and `url_passthrough` belong to the site and default to false. When one of them is true, the package prints `gtag('set', …)` immediately after the consent default. When it is false, that call is not printed.

The default mode is basic: a tag is inserted only after the visitor allows its category. Advanced mode loads the tag immediately, with the signals denied, so Google can model the missing hits. It happens only when a site sets `google_tag_manager.load` to `immediate`. Treat that as a deliberate exception.

A category with no enabled service is hidden. Necessary is always shown. Set `banner.show_empty_categories` to true to show the empty ones too. A site may also list `categories` and show only those keys.

If a site has both a Tag Manager id and a direct Analytics id, neither tag is removed. The package writes one log warning per request, because page views can be counted twice.

## Services

An empty id disables a service. IDs belong in the environment of the application.

| Key | Category | What it does |
|---|---|---|
| `google_tag_manager` | any optional category | Loads after the visitor allows at least one optional category. `load` is `after_consent` (default) or `immediate`. |
| `google_analytics` | statistics | gtag.js. Cookies `_ga` and `_ga_*`. |
| `google_ads` | marketing | gtag.js with an `AW-` id. Cookies `_gcl_*`. Conversion labels live under `conversions` or `conversion_label`. |
| `meta_pixel` | marketing | `fbq('consent', 'revoke')` runs before `fbq('init')`. After marketing consent, `fbq('consent', 'grant')`. Cookies `_fbp` and `_fbc`. |
| `sklik` | marketing | Seznam Event Measurement. One `sem_id`. The script is `https://l.seznam.cz/sul.js`. |

Sklik is not the old `rc.js` retargeting script. Consent is `SEM('updateConsent', { consent_mode })` with the same signals as Consent Mode. Events are `SEM('track', …)`. Personal data is sent only with `SEM('updateUserData', …)`, and only when the application passed those fields. They are not placed inside `track`.

`load: after_consent` (the default) prints `sul.js` only after marketing consent. `load: always` prints it even before a choice, with the ad signals denied. Revoking marketing calls `updateConsent` again with those signals denied. The cookies Sklik reports are `sid` and `udid`.

Every inserted script has `data-cookie-consent` and `data-category`, so the browser script can remove it when that category is revoked.

## Your own service

Register a driver, then use its name under `sites.*.services`. The closure receives that site's config array.

```php
use SloukaPetr\CookieConsent\Facades\CookieConsent;
use SloukaPetr\CookieConsent\Services\BaseService;

CookieConsent::extend('mine', function (array $config) {
    return new class($config) extends BaseService
    {
        public function __construct(array $config)
        {
            parent::__construct('mine', $config);
        }

        public function category(): ?string
        {
            return 'statistics';
        }
    };
});
```

An unknown service key throws `Unknown cookie consent service [name]`.

## Events

Queue an event during a request. The next rendered banner prints it once, and only if that category is allowed. Without consent the event is dropped. It does not wait for a later choice.

```php
use SloukaPetr\CookieConsent\Facades\CookieConsent;

CookieConsent::event('purchase', [
    'value' => 49,
    'currency' => 'EUR',
    'transaction_id' => '1001',
], 'marketing');
```

The package does not change the data you pass. The same call also prints `gtag('event', 'conversion', { send_to })` when Google Ads has a label for `purchase`. Meta and Sklik receive it only when their `events` map names that event. For Sklik, personal fields (`em`, `ph`, `fn`, `ln`, `ge`, `db`, `ct`, `zp`, `sr`, `country`) go to `SEM('updateUserData', …)` first and are left out of `SEM('track', …)`.

In the browser the same rule applies:

```js
CookieConsent.track('purchase', {value: 49, currency: 'EUR'}, 'marketing');
```

## JavaScript

The package ships one script, with no jQuery, no Axios and no build. `assets.javascript` is `inline` by default. Set it to `file` to load `public/vendor/cookie-consent/cookie-consent.js` instead.

| Call | Effect |
|---|---|
| `CookieConsent.get()` | `{decision, categories, signals}`, or `null` when there is no choice |
| `CookieConsent.open()` | Opens the bar on the settings |
| `CookieConsent.track(name, data, category)` | Sends an event when that category is allowed |

After a choice is stored, the script updates Consent Mode, pushes `cookie_consent_update` to `dataLayer` (the name is `events.data_layer`), deletes the revoked cookies, removes scripts of revoked services, inserts the newly allowed ones and closes the bar. It dispatches `cookie-consent:updated` on `window`. It listens for `cookie-consent:open-settings` on `window` and on `document`, and opens the settings once. The choice is posted to the form's `action` attribute, so a submit button named `action` does not replace the URL. Listeners on the bar are attached once (`data-cookie-consent-booted`). `boot` runs on `DOMContentLoaded` and again on `livewire:navigated`. A failed request leaves the bar open and shows a generic error.

Scripts printed by `@cookieConsentHead` carry `data-navigate-once`, so a Livewire `wire:navigate` does not run them a second time.

## Consent log

Off by default. Turn it on with `log.enabled`. Each stored choice is then written to `cookie_consent_logs`: consent id, site, version, decision, categories, optional IP, optional user agent and optional user id. Refusing a category that was previously allowed is stored as `withdraw`. A database error is written to the log and does not block the choice.

`log.ip` is `anonymized` (the last IPv4 octet becomes `0`, IPv6 is kept to /48), `full` or `none`. `log.user_agent` defaults to false. `log.user_id` defaults to true and stores the authenticated user's id without a foreign key. `retention_days` defaults to 365.

```bash
php artisan cookie-consent:prune
```

The command deletes rows older than `retention_days`. The daily schedule is registered only while the log is enabled.

`SloukaPetr\CookieConsent\Models\ConsentLog` is for reading. `forSite($key)` and `consentId($uuid)` filter the query.

## Banner

The bar is fixed to the bottom of the page. It uses `role="region"`, not a modal: no overlay and no scroll lock, so the page stays usable. Reject all and Accept all use the same class and the same size. Settings expands inside the bar. The summary places the text on the left and the buttons on the right. Below 900px the buttons move under the text. Below 640px Reject all and Accept all sit on one row and Settings spans the row under them. The form scrolls inside the bar when it is taller than the viewport, and on a narrow screen it stays within 70vh.

The summary text is built from the categories the site actually shows. Necessary cookies are described as always stored. Statistics, marketing and preferences are mentioned only when that category is visible. When the site shows only Necessary, the text is the necessary-only sentence and the summary offers Got it and Close instead of Reject all and Accept all. Both store a necessary-only choice, because there is nothing optional to accept. Settings stays, so the visitor can read which necessary cookies exist.

Nothing optional is checked beforehand. Necessary is checked, disabled and shown as a locked switch. Opening the settings again shows the stored choice. The first layer includes the site name from `name` and the policy link. An empty `<x-cookie-consent::settings-link>` uses the translation “Cookie settings” / “Nastavení cookies”.

The settings panel lists categories as cards. A single card stays at most `--cookie-consent-category-max-width` (24rem) and lines up on the left; it does not stretch across the bar. Three cards share the row. Below 640px the cards stack at full width. `min(1fr, …)` cannot be the maximum of `minmax()` — the browser drops that declaration — so the cap is `max-width` on the card. Each card has the title and a switch on the right, the description, and a collapsed list of services and cookies (name, purpose, provider, lifetime). Those fields stack inside the card, because a card is at most 24rem wide. Below 640px each field also shows its label.

The panel footer places Save choice on the left (outline) and Reject all with Accept all on the right, in the same choice style. Below 640px the footer stacks Accept all, Reject all, then Save choice. A close control dismisses the panel without storing a choice, so optional cookies stay off. Escape does the same.

Colors, type, radius and shadow are CSS variables on `.cookie-consent`. An application maps them onto its own theme (for example daisyUI tokens) by setting the variables, in published CSS or on `.cookie-consent`:

```css
.cookie-consent {
    --cookie-consent-bg: var(--color-base-100);
    --cookie-consent-text: var(--color-base-content);
    --cookie-consent-button: var(--color-primary);
}
```

| Variable | Role |
|---|---|
| `--cookie-consent-bg` | background |
| `--cookie-consent-text` | text |
| `--cookie-consent-muted` | secondary text |
| `--cookie-consent-border` | top border and category cards |
| `--cookie-consent-surface` | category cards |
| `--cookie-consent-button` | both choice buttons and the on state of a switch |
| `--cookie-consent-link` | policy and vendor links |
| `--cookie-consent-max-width` | width of the bar contents |
| `--cookie-consent-category-max-width` | maximum width of one category card (24rem) |
| `--cookie-consent-button-text` | label on those buttons and the switch knob when on |
| `--cookie-consent-focus` | keyboard focus |
| `--cookie-consent-radius` | buttons, cards and the close control |
| `--cookie-consent-shadow` | bar shadow |
| `--cookie-consent-card-shadow` | category card shadow |
| `--cookie-consent-danger` | error text |
| `--cookie-consent-font` | font |

Dark colors follow `prefers-color-scheme`. Set `banner.theme` to `light` or `dark` to force one. Publish the views when you need different markup. Publish the CSS when you want to replace the file instead of overriding the variables.

## Content Security Policy

`csp_nonce` may be a string or a callback:

```php
'csp_nonce' => fn () => Vite::cspNonce(),
```

Every script the package prints receives that nonce.

## Translations

The package ships `cs` and `en` for the bar, the categories, the necessary-cookie descriptions and the service descriptions. Durations use the same files. There is no company name in those strings. Publish `cookie-consent-lang` to change them. The banner title uses the site `name`.

## License

MIT. See [LICENSE](LICENSE).
