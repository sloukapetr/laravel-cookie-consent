# Changelog

## 2.0.0 - 2026-12-09

- New namespace `SloukaPetr\CookieConsent` and config `cookie-consent.php`.
- One encrypted consent cookie per site, with a version and two lifetimes.
- Host matching for several sites. No banner and no tags when the host does not match.
- Categories mapped to Google Consent Mode v2 signals.
- Bottom bar, equal reject and accept actions, and a single script with no build step.
- Google Tag Manager, Google Analytics, Google Ads, Meta Pixel and Seznam Event Measurement (Sklik, `sul.js`).
- Event queue for the next page, including ads conversions and SEM `track`.
- Optional consent log, anonymized IP and `cookie-consent:prune`.
- Custom services through `CookieConsent::extend()`.
