# Úkoly – laravel-cookie-consent v2

Přepis balíčku `sloukapetr/laravel-cookie-consent` na major verzi 2 (jmenný prostor `SloukaPetr\CookieConsent`). Balíček je obecný pro jakýkoli Laravel. První uživatel bude aplikace it-elektro, ta se napojí samostatným úkolem v jejím repozitáři.

Pravidla pro všechny úkoly:
- jeden úkol = jedna ověřitelná věc, v uvedeném pořadí,
- každý úkol má Pest test, celá sada projde, na konci `vendor/bin/pint --dirty --format agent`,
- žádná reálná ID, domény ani texty konkrétního webu, hosty `example.test`,
- necommitovat, dokud o to Petr neřekne.

| Úkol | Název | Stav |
|---|---|---|
| 001 | [Kostra verze 2: jmenný prostor, provider a config](001-kostra-v2.md) | hotovo |
| 002 | [Výběr webu podle hostu](002-weby-podle-hostu.md) | hotovo |
| 003 | [Kategorie a mapování na signály Consent Mode](003-kategorie-a-signaly.md) | hotovo |
| 004 | [Uložený souhlas: šifrovaná cookie s verzí a platností](004-cookie-souhlasu.md) | hotovo |
| 005 | [Uložení volby: POST, Livewire a mazání cookies při odvolání](005-ulozeni-volby-a-odvolani.md) | hotovo |
| 006 | [Lišta: view, CSS, texty a přístupnost](006-lista-view-a-css.md) | hotovo |
| 007 | [@cookieConsentHead: Consent Mode v2 a vkládání skriptů](007-hlava-a-consent-mode.md) | hotovo |
| 008 | [Služby: rozhraní, extend(), Google Tag Manager a Google Analytics](008-sluzby-zaklad-gtm-ga.md) | hotovo |
| 009 | [Služby: Google Ads, Meta Pixel a Sklik](009-sluzby-ads-meta-sklik.md) | hotovo |
| 010 | [JavaScript: jeden soubor, API a změna souhlasu bez obnovení](010-javascript-api.md) | hotovo |
| 011 | [Brána událostí a konverzí](011-brana-udalosti.md) | hotovo |
| 012 | [Záznam souhlasů a prune](012-zaznam-souhlasu-a-prune.md) | hotovo |
| 013 | [README, CHANGELOG a přechod z verze 1](013-readme-a-upgrade.md) | hotovo |
| 014 | [Otevřené nastavení: skrytá horní tlačítka a patička s volbami](014-nastaveni-chovani-a-paticka.md) | hotovo (necommitnuto) |
| 015 | [Čtení souhlasu, když prohlížeč pošle stejnou cookie víckrát](015-cteni-vicenasobne-cookie.md) | hotovo |
| 016 | [Nastavení cookies: šířka karet, rozložení tlačítek, texty a vzhled](016-sirka-karet-kategorii.md) | hotovo |

## Rozhodnuto
- Retence záznamu: výchozí `retention_days` 365. Aplikace si nastaví vlastní.
- IP v záznamu: výchozí `anonymized`.
- Sklik je SEM (`sul.js`, `sem_id`). `load`: `after_consent` (výchozí) nebo `always`. Souhlas jde přes `SEM('updateConsent', { consent_mode })`. Události jsou `SEM('track', …)`. Osobní údaje jen `SEM('updateUserData', …)`, když je předá aplikace. Starý `rc.js` se nedělá.
- `legacy_cookies` na webu: při nové volbě se uvedené cookies smažou.
- Skripty z `@cookieConsentHead` mají `data-navigate-once`. `ads_data_redaction` a `url_passthrough` jsou volby webu, výchozí false.
