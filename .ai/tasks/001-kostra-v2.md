# 001 – Kostra verze 2: jmenný prostor, provider a config

Stav: hotovo | Větev: 2.x | Pořadí: první

## Cíl
Začít major verzi 2 na čistém základu: nový jmenný prostor `SloukaPetr\CookieConsent`, nový service provider, config `config/cookie-consent.php`, testovací prostředí Pest a Orchestra Testbench. Starý kód Whitecube se odstraní.

## Kontext
- Dnes je to fork Whitecube, tag v1.4.0, větev `main`, jmenný prostor `Whitecube\LaravelCookieConsent` (ověřeno 9. 12. 2026):
  - `composer.json`: `php ^8.5`, `laravel/framework ^13`, dev `pestphp/pest ^3.7`, `orchestra/testbench ^11.0`, `livewire/livewire ^4.1`, `mockery/mockery`. Provider `Whitecube\LaravelCookieConsent\ServiceProvider`, aliasy `Cookies` a `CookieConsentSite`.
  - `config/cookieconsent.php`, `routes/web.php` (GET `script`, POST `accept-all`, `accept-essentials`, `configure`, `reset`, `settings`), `src/` (CookiesManager, CookiesRegistrar, kategorie, `Sites`, `Livewire`, `Http`, `Facades`, `Concerns`), `stubs/CookiesServiceProvider.php`.
  - Frontend: `resources/js`, `resources/scss`, `webpack.mix.js`, `package.json`, `package-lock.json`, sestavené `dist/` (cookies.js, script.js, style.css, mix-manifest.json) a `laravel-cookie-consent.gif` (2,2 MB) v repozitáři.
  - Testy: `tests/Pest.php`, `OrchestraTestCase.php`, `PhpUnitTestCase.php`, `tests/Feature`, `tests/Unit`. Workflow `.github/workflows/run-tests.yml`.
- Composer název zůstává `sloukapetr/laravel-cookie-consent`.
- Ruší se: Hotjar, jazyky kromě cs a en, Laravel Mix, Axios, registrace cookies přes callback ve vlastním service provideru aplikace, rozbitý JS.
- Zdroj rozhodnutí: zadání pro v2 (Petr, 9. 12. 2026) a projektový dokument „Marketing – měření, souhlas a konverze (návrh)“, body 3.2, 3.10 a 5. Fakta o dnešním kódu ověř v repozitáři.

## Kroky
1. Nová větev pro v2 (např. `2.x`) z `main`. Tag ani release nedělej.
2. `composer.json`: autoload `SloukaPetr\CookieConsent\` → `src/`, testy `SloukaPetr\CookieConsent\Tests\`. Podpora zůstává `php ^8.5` a `laravel/framework ^13`. Livewire jen v `suggest` a `require-dev`, ne v `require`. Dev: `pestphp/pest` (aktuální major, kterou podporuje Testbench 11), `orchestra/testbench ^11`, `laravel/pint`. Klíčová slova bez `whitecube`. Aliasy `Cookies` a `CookieConsentSite` nahradí jedna facade `CookieConsent`. Autory Whitecube nech v `composer.json` a v LICENSE (fork MIT).
3. Smaž starý kód, views, JS, SCSS, `dist/`, `webpack.mix.js`, `package.json`, `package-lock.json`, `stubs/`, staré routy, překlady kromě cs a en a GIF. Nic z nich nepřenášej bez důvodu. Staré testy smaž, nové vznikají v každém úkolu.
4. `CookieConsentServiceProvider` (auto-discovery v `extra.laravel`): merge configu, publikace configu (`cookie-consent-config`), views (`cookie-consent-views`), překladů (`cookie-consent-lang`), assetů (`cookie-consent-assets`) a migrace (`cookie-consent-migrations`). Zatím jen registrace, obsah přijde v dalších úkolech.
5. `config/cookie-consent.php` s kostrou klíčů a komentáři: `cookie` (name, domain, secure, same_site), `sites`, `categories`, `consent_mode`, `services`, `events`, `log`, `banner`. Hodnoty obecné, hosty `example.test`.
6. Facade `CookieConsent` (zatím prázdná služba `CookieConsentManager`, scoped singleton = jedna instance na request).
7. `tests/TestCase.php` s Testbench, `phpunit.xml`, `pint.json`. GitHub Actions workflow na Pest a Pint, pokud v repozitáři workflow je nebo má být.

## Nedělat
- Nesahat na aplikaci it-elektro ani jinou aplikaci. Pracuje se jen v repozitáři balíčku.
- Žádná reálná ID, domény, názvy firem, texty ani služby konkrétního webu v kódu, testech, README ani ukázkovém configu. Hosty jen `example.test` (a `*.example.test`), ID z `env()`, v testech smyšlené hodnoty (`GTM-TEST123`, `G-TEST123`).
- Nestavět Meta Conversions API, Marketing API, Business Extension, Sklik API ani odesílání e-mailu, telefonu nebo adresy.
- Necommitovat, dokud o to Petr neřekne.

## Hotovo když
- `composer validate` projde, balíček se v Testbench načte, config jde publikovat a obsahuje klíče z kroku 5.
- V `src/` ani `tests/` není řetězec `Whitecube`.
- Test: provider je zaregistrovaný, facade vrací stejnou instanci během jednoho requestu.
- Pest test podle „Hotovo když“, celá sada `vendor/bin/pest` projde.
- `vendor/bin/pint --dirty --format agent`.

## Po dokončení
Stav v `.ai/tasks/README.md`, shrnutí: co se změnilo, co jsi rozhodl sám, co chybí. Necommitovat.

## Shrnutí
Větev `2.x`. Jmenný prostor `SloukaPetr\CookieConsent`, provider, facade `CookieConsent`, prázdný `CookieConsentManager` jako scoped vazba, config `config/cookie-consent.php`. Starý kód Whitecube, Mix, dist, routy a testy verze 1 jsou pryč. Pest 4 prošlo (provider, publikace configu, žádný starý jmenný prostor v `src/` a `tests/`). Pint prošel. Necommitováno.

Rozhodnuto při kostře: CI jen PHP 8.5 a Laravel 13, protože to vyžaduje `composer.json`. Pest se nařešil na 4. Config už nese klíče pozdějších úkolů (`legacy_cookies`, `ads_data_redaction`, `url_passthrough`, `retention_days` 365, Sklik `load`), chování k nim ještě není. `csp_nonce` je v configu jako `null`. Autoři Whitecube zůstávají v `composer.json` a v LICENSE.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** hotovo
- **Co je hotové:** Začít major verzi 2 na čistém základu: nový jmenný prostor SloukaPetr\CookieConsent, nový service provider, config config/cookie-consent.php, testovací prostředí Pest a Orchestra Testbench. Starý kód Whitecube se odstraní.
- **Odchylky:** nesoulad — stav v README je hotovo, commit `^001:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
