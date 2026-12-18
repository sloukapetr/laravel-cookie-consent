# 002 – Výběr webu podle hostu

Stav: hotovo | Větev: 2.x | Pořadí: po 001

## Cíl
Jedna aplikace může obsluhovat víc webů. Balíček podle hostu requestu vybere konfiguraci webu. Bez shody nic nevykreslí.

## Kontext
- Dnes balíček umí víc webů podle hostu, zástupné znaky a odkaz `@config.klic` (host se vezme z jiné hodnoty configu). Ověř v kódu verze 1, jak to funguje, a chování převezmi.
- Web má: `hosts` (pole), `consent_version` (int), `policy` (routa, URL, nebo pole podle jazyka), `cookie` (přepsání jména nebo domény), `categories` (volitelně omezení), `services` (konfigurace služeb s ID).
- Zdroj rozhodnutí: zadání pro v2 (Petr, 9. 12. 2026) a projektový dokument „Marketing – měření, souhlas a konverze (návrh)“, body 3.2, 3.10 a 5. Fakta o dnešním kódu ověř v repozitáři.

## Kroky
1. `SiteResolver`: projde `sites` v pořadí, první shoda vyhrává. Vzor hostu: přesný (`www.example.test`), zástupný znak (`*.example.test`), catch-all (`*`), odkaz `@config.app.url_host` apod. (hodnota se přečte z configu a z URL se vezme host).
2. Catch-all patří na konec. Když je dřív, zapiš varování do logu (jednou za request) a pokračuj.
3. Bez shody: `CookieConsent::site()` vrací `null`, lišta ani měření se nevykreslí, Consent Mode se nevypíše.
4. Hodnoty objekt `Site` (readonly): klíč, hosty, verze, policy, nastavení cookie, služby.
5. `policy`: název routy (`route()` jen když existuje), absolutní URL, nebo pole `['cs' => …, 'en' => …]` podle `app()->getLocale()` s fallbackem.

## Nedělat
- Nesahat na aplikaci it-elektro ani jinou aplikaci. Pracuje se jen v repozitáři balíčku.
- Žádná reálná ID, domény, názvy firem, texty ani služby konkrétního webu v kódu, testech, README ani ukázkovém configu. Hosty jen `example.test` (a `*.example.test`), ID z `env()`, v testech smyšlené hodnoty (`GTM-TEST123`, `G-TEST123`).
- Nestavět Meta Conversions API, Marketing API, Business Extension, Sklik API ani odesílání e-mailu, telefonu nebo adresy.
- Necommitovat, dokud o to Petr neřekne.

## Hotovo když
- Testy: přesná shoda, zástupný znak, odkaz `@config`, první shoda vyhrává, catch-all jako poslední, host bez shody = `null`, policy jako routa, URL i pole jazyků.
- Pest test podle „Hotovo když“, celá sada `vendor/bin/pest` projde.
- `vendor/bin/pint --dirty --format agent`.

## Po dokončení
Stav v `.ai/tasks/README.md`, shrnutí: co se změnilo, co jsi rozhodl sám, co chybí. Necommitovat.

## Shrnutí
`SiteResolver` a readonly `Site`. `CookieConsent::site()` vrací web podle hostu requestu, bez shody `null`. Přesná shoda, zástupný znak, `@config` (z URL se bere host, prázdná hodnota se zahodí) a první shoda. Catch-all, který není poslední, jednou za request zapíše varování a pozdější konkrétní web pořád vyhraje. `policyUrl()` umí routu, absolutní URL a pole podle jazyka (jazyk, pak fallback, pak první neprázdná hodnota). Pest 11 testů prošlo, Pint taky. Necommitováno.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** hotovo
- **Co je hotové:** Jedna aplikace může obsluhovat víc webů. Balíček podle hostu requestu vybere konfiguraci webu. Bez shody nic nevykreslí.
- **Odchylky:** nesoulad — stav v README je hotovo, commit `^002:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
