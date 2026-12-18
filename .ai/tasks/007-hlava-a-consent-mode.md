# 007 – @cookieConsentHead: Consent Mode v2 a vkládání skriptů

Stav: hotovo | Větev: 2.x | Pořadí: po 006

## Cíl
Direktiva do `<head>` vypíše výchozí stav Consent Mode dřív než jakýkoli měřicí skript, při uloženém souhlasu hned update, a vloží jen ty skripty, které souhlas dovoluje.

## Kontext
- Consent Mode v2 není účet ani API. Je to pokyn pro značky Googlu. Default musí být první. Google si volbu nepamatuje, takže update se vypisuje na každé stránce z uložené cookie.
- V EHP bez `ad_user_data` a `ad_personalization` Google neuzná konverze ani remarketing.
- Výchozí režim **basic**: značka se vloží až po souhlasu se svou kategorií. **Advanced** (značka hned, signály denied, kvůli modelování) jen když to web výslovně nastaví (u GTM `load: immediate`).
- Zdroj rozhodnutí: zadání pro v2 (Petr, 9. 12. 2026) a projektový dokument „Marketing – měření, souhlas a konverze (návrh)“, body 3.2, 3.10 a 5. Fakta o dnešním kódu ověř v repozitáři.

## Kroky
1. `@cookieConsentHead`: `window.dataLayer`, funkce `gtag`, `gtag('consent','default', {…všechny signály denied kromě security_storage granted…, wait_for_update: 500})`. Hodnoty z mapování (úkol 003), `wait_for_update` z configu.
2. Když je platný souhlas: hned pod tím `gtag('consent','update', {…})` podle kategorií.
3. Pak skripty služeb, které souhlas dovoluje (nebo v advanced režimu hned). Každý vložený `<script>` má `data-cookie-consent="{služba}"` a `data-category="{kategorie}"`, aby ho JS uměl odstranit.
4. `@cookieConsentBanner` před `</body>`: lišta (úkol 006), JS (úkol 010) a konfigurace pro JS jako JSON (`<script type="application/json" id="cookie-consent-config">`): kategorie, signály, služby a jejich skripty pro dovložení, jména cookies ke smazání, URL routy, název události.
5. Nonce: když aplikace nastaví nonce (`Vite::cspNonce()` nebo config `csp_nonce`), dostane ho každý vypsaný `<script>`.
6. Každý `<script>` z `@cookieConsentHead` má `data-navigate-once`, aby ho Livewire `wire:navigate` nenačetl znovu.
7. Volby webu `ads_data_redaction` a `url_passthrough`, obě výchozí `false`. Když je některá `true`, hned za `gtag('consent','default', …)` následuje `gtag('set', 'ads_data_redaction', true)` a `gtag('set', 'url_passthrough', true)` jen pro ty, které jsou zapnuté. Při `false` se `gtag('set', …)` nevypisuje.
8. Host bez shody: direktivy nevypíšou nic.

## Nedělat
- Nesahat na aplikaci it-elektro ani jinou aplikaci. Pracuje se jen v repozitáři balíčku.
- Žádná reálná ID, domény, názvy firem, texty ani služby konkrétního webu v kódu, testech, README ani ukázkovém configu. Hosty jen `example.test` (a `*.example.test`), ID z `env()`, v testech smyšlené hodnoty (`GTM-TEST123`, `G-TEST123`).
- Nestavět Meta Conversions API, Marketing API, Business Extension, Sklik API ani odesílání e-mailu, telefonu nebo adresy.
- Necommitovat, dokud o to Petr neřekne.

## Hotovo když
- Testy (HTML): default je před prvním skriptem služby; bez souhlasu žádný skript služby (basic); se souhlasem statistics update s `analytics_storage: granted` a skript statistické služby; `load: immediate` vloží GTM hned se signály denied; nonce na všech skriptech; každý skript z `@cookieConsentHead` má `data-navigate-once`; `ads_data_redaction` a `url_passthrough` při `false` nevypíšou `gtag('set')`, při `true` ho vypíšou hned za consent default a jen pro zapnutou volbu; host bez shody prázdný výstup.
- Pest test podle „Hotovo když“, celá sada `vendor/bin/pest` projde.
- `vendor/bin/pint --dirty --format agent`.

## Po dokončení
Stav v `.ai/tasks/README.md`, shrnutí: co se změnilo, co jsi rozhodl sám, co chybí. Necommitovat.

## Shrnutí
`@cookieConsentHead` píše Consent Mode default před značky, update až při uložené volbě a jen povolené skripty. Každý skript má `data-navigate-once` a nonce, když je nastavené. `ads_data_redaction` a `url_passthrough` se vypisují jen když jsou zapnuté. Host bez shody nic nevypíše. Necommitováno.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** hotovo
- **Co je hotové:** Direktiva do <head> vypíše výchozí stav Consent Mode dřív než jakýkoli měřicí skript, při uloženém souhlasu hned update, a vloží jen ty skripty, které souhlas dovoluje.
- **Odchylky:** nesoulad — stav v README je hotovo, commit `^007:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
