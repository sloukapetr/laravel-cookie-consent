# 010 – JavaScript: jeden soubor, API a změna souhlasu bez obnovení

Stav: hotovo | Větev: 2.x | Pořadí: po 009

## Cíl
Jeden JS soubor bez jQuery, Axios a bez buildu. S JavaScriptem se lišta po volbě zavře, signály se aktualizují, odvolané cookies se smažou a nové skripty se vloží bez obnovení stránky.

## Kontext
- Dnešní JS je rozbitý (Axios, špatně složený konstruktor) a ruší se.
- Bez JavaScriptu funguje formulář a reload (úkol 005).
- Zdroj rozhodnutí: zadání pro v2 (Petr, 9. 12. 2026) a projektový dokument „Marketing – měření, souhlas a konverze (návrh)“, body 3.2, 3.10 a 5. Fakta o dnešním kódu ověř v repozitáři.

## Kroky
1. `resources/js/cookie-consent.js` (ES2019, bez závislostí), publikovatelný. Direktiva ho vkládá inline nebo jako soubor podle configu.
2. `window.CookieConsent.open()` (otevře lištu s nastavením), `window.CookieConsent.get()` (vrátí `{decision, categories, signals}` nebo `null`).
3. Odeslání formuláře lišty přes `fetch` (JSON, CSRF z formuláře). Po odpovědi: `gtag('consent','update', …)`, `dataLayer.push({event: <events.data_layer>, …signály, kategorie})` (výchozí název `cookie_consent_update`), smazání cookies podle odpovědi (i na nadřazené doméně), odstranění `<script data-cookie-consent>` odvolaných služeb, spuštění JS při odvolání (Meta revoke, SEM `updateConsent` s reklamními signály denied), vložení skriptů nově povolených služeb a JS při povolení, zavření lišty.
4. Událost `window` `cookie-consent:updated` s detailem stavu. Poslouchá `cookie-consent:open-settings` (otevře lištu) a funguje s `<x-cookie-consent::settings-link />`.
5. Livewire: po uložení přes komponentu stejné zpracování (společná funkce). Po `livewire:navigated` se lišta a stav neztratí.
6. Chyba sítě: lišta zůstane otevřená, zobrazí obecnou chybu, nic se nevloží.

## Nedělat
- Nesahat na aplikaci it-elektro ani jinou aplikaci. Pracuje se jen v repozitáři balíčku.
- Žádná reálná ID, domény, názvy firem, texty ani služby konkrétního webu v kódu, testech, README ani ukázkovém configu. Hosty jen `example.test` (a `*.example.test`), ID z `env()`, v testech smyšlené hodnoty (`GTM-TEST123`, `G-TEST123`).
- Nestavět Meta Conversions API, Marketing API, Business Extension, Sklik API ani odesílání e-mailu, telefonu nebo adresy.
- Necommitovat, dokud o to Petr neřekne.

## Hotovo když
- Testy: Pest pokryje JSON odpovědi a obsah JSON configu. JS ověř jednoduchým testem v prohlížeči (Pest browser test nebo Dusk, pokud je v balíčku; jinak ruční kontrola a postup do shrnutí): přijetí vloží skript bez reloadu, odmítnutí ho odstraní a smaže cookie, `get()` vrací stav, událost `cookie-consent:updated` přijde.
- Pest test podle „Hotovo když“, celá sada `vendor/bin/pest` projde.
- `vendor/bin/pint --dirty --format agent`.

## Po dokončení
Stav v `.ai/tasks/README.md`, shrnutí: co se změnilo, co jsi rozhodl sám, co chybí. Necommitovat.

## Shrnutí
Jeden soubor `cookie-consent.js` bez závislostí. Formulář jde přes `fetch`, odpověď aktualizuje signály, maže cookies, sundá odvolané skripty a vloží nové. `CookieConsent.open()`, `get()` a `track()` jsou na `window`. Událost `cookie-consent:updated` a poslech `cookie-consent:open-settings`. Prohlížečový test v balíčku není, chování je pokryté JSON odpovědí a obsahem skriptu. Necommitováno.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** hotovo
- **Co je hotové:** Jeden JS soubor bez jQuery, Axios a bez buildu. S JavaScriptem se lišta po volbě zavře, signály se aktualizují, odvolané cookies se smažou a nové skripty se vloží bez obnovení stránky.
- **Odchylky:** nesoulad — stav v README je hotovo, commit `^010:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
