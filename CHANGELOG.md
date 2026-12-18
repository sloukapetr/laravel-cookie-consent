# Changelog

## 2.0.9 - 2026-12-18

- Category cards are capped by `--cookie-consent-category-max-width` (24rem). One card stays on the left instead of stretching across the bar, and three cards sit side by side. Below 640px the cards stack at full width.
- Save choice sits on the left of the settings footer, in the outline style. Reject all and Accept all stay on the right and share the same classes. Below 640px the footer stacks Accept all, Reject all, then Save choice.
- The summary text is built from the categories the site actually shows. Necessary cookies are described as always stored. A site with only Necessary offers Got it and Close instead of Reject all and Accept all.
- Necessary is a locked switch. Each category can expand a list of services and cookies (name, purpose, provider, lifetime). Cards use `--cookie-consent-card-shadow` and `--cookie-consent-radius`.
- The open settings panel has a close control that does not store a choice. Optional cookies stay off.

## 2.0.8 - 2026-12-17

- A consent cookie is read even when the browser sends an older copy of the same name first. PHP keeps only one value; the package now tries every value in the `Cookie` header and keeps the newest one that decrypts.
- Storing a choice also expires that cookie on the parent domain and on the host used as a `Domain` attribute, so a leftover copy does not hide the new choice. The cookie jar keeps one cookie per name and path, so those deletions are attached to the response directly.

## 2.0.5 - 2026-12-11

- The Sklik vendor policy link points at Seznam's privacy policy. The previous help URL returned 404.

## 2.0.4 - 2026-12-10

- The consent cookie lifetime reads `12 months, 6 months if rejected` when acceptance lasts 365 days and refusal lasts 180 days.
- A necessary service that only declares cookies is listed like the built-in rows: cookie name, description, lifetime. A service with no cookies keeps its name, description and policy link.

## 2.0.3 - 2026-12-10

- The Necessary category lists the consent cookie, the Laravel session cookie and `XSRF-TOKEN`. Set `necessary_cookies.auto` to false to list only site services.
- Cookie lifetimes are translated for Czech and English, including `400 days`, `2 hours`, `12 months` and until the browser closes.
- Save choice sits in the same row as the category cards. With only Necessary it stays beside that card.

## 2.0.2 - 2026-12-10

- A stored choice keeps the bar in the page with the `hidden` attribute. `CookieConsent.open()` shows it with the settings expanded.
- `GET /cookie-consent` renders the bar inside `settings_layout`. The default layout is a plain page with a title and the package stylesheet.
- `policy_label` on a site sets the policy link text. An empty value uses the translation.

## 2.0.1 - 2026-12-10

- The banner posts with `form.getAttribute('action')`. A submit button named `action` no longer sends the choice to `/[object RadioNodeList]`.
- Settings and submit listeners are attached once per banner (`data-cookie-consent-booted`), so the first Livewire `livewire:navigated` does not open and close the panel.
- `cookie-consent:open-settings` is handled on `window` and `document`, and opens the settings once.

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
