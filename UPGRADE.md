# Upgrade from 1.x to 2.0

Version 2 is a new package under the namespace `SloukaPetr\CookieConsent`. A 1.x install does not keep working after the upgrade.

- Replace `Whitecube\LaravelCookieConsent` with `SloukaPetr\CookieConsent`. The facade is `SloukaPetr\CookieConsent\Facades\CookieConsent`.
- Publish the config again. The file is `config/cookie-consent.php`. The old `config/cookieconsent.php` is not read.
- Replace the old banner and script includes with `@cookieConsentHead` in `<head>` and `@cookieConsentBanner` before `</body>`.
- The Livewire component is `cookie-consent` (`<livewire:cookie-consent />`). It is optional. The form works without Livewire.
- Hotjar is gone. Register a custom service with `CookieConsent::extend()` if you still need another tag.
- The 1.x callback that registered cookies is gone. Categories and services are config.
- Consent stored by 1.x is ignored. The bar is shown again and the visitor chooses again.
- The cookie is encrypted and carries a version. Raising `consent_version` on a site asks again.
