# 011 – Brána událostí a konverzí

Stav: hotovo | Větev: 2.x | Pořadí: po 010

## Cíl
Aplikace pošle událost (registrace, nákup, předplatné) a balíček ji předá do `dataLayer` nebo do značky jen tehdy, když to souhlas dovoluje.

## Kontext
- Co se prodalo a za kolik, balíček nezná. Data dodá aplikace.
- Událost často vzniká na serveru při přesměrování (platba), takže se musí doručit na další vykreslené stránce.
- Zdroj rozhodnutí: zadání pro v2 (Petr, 9. 12. 2026) a projektový dokument „Marketing – měření, souhlas a konverze (návrh)“, body 3.2, 3.10 a 5. Fakta o dnešním kódu ověř v repozitáři.

## Kroky
1. PHP API: `CookieConsent::event(string $name, array $data = [], string $category = 'statistics')`. Uloží událost do session (fronta). Další vykreslení `@cookieConsentBanner` ji vypíše a z fronty odstraní.
2. Vypsání jen když je kategorie povolená: do `dataLayer.push({event: name, …data})`. Bez souhlasu se událost zahodí (nečeká na budoucí souhlas).
3. Volitelně přímo do značky: když web má `google_ads` se štítkem pro danou událost, `gtag('event','conversion', {send_to: 'AW-…/štítek', value, currency, transaction_id})`. Meta a Sklik jen když to config služby mapuje (`events` v configu služby). Sklik je SEM událost `SEM('track', název, data)` po souhlasu s marketingem. Když aplikace v datech předá osobní údaje, nejdřív `SEM('updateUserData', …)` a do `track` ty údaje nedávej. Bez předaných údajů `updateUserData` nevolat.
4. JS API: `CookieConsent.track(name, data, category)` se stejným pravidlem.
5. Data se neupravují ani neobohacují. Osobní údaje (e-mail, telefon, adresa) balíček nepřidává. Když je aplikace pošle v `data`, je to její odpovědnost (README).

## Nedělat
- Nesahat na aplikaci it-elektro ani jinou aplikaci. Pracuje se jen v repozitáři balíčku.
- Žádná reálná ID, domény, názvy firem, texty ani služby konkrétního webu v kódu, testech, README ani ukázkovém configu. Hosty jen `example.test` (a `*.example.test`), ID z `env()`, v testech smyšlené hodnoty (`GTM-TEST123`, `G-TEST123`).
- Nestavět Meta Conversions API, Marketing API, Business Extension, Sklik API ani odesílání e-mailu, telefonu nebo adresy.
- Necommitovat, dokud o to Petr neřekne.

## Hotovo když
- Testy: událost se statistics souhlasem se vypíše do dataLayer na další stránce a jen jednou; bez souhlasu se zahodí; Google Ads konverze se štítkem z configu jen s marketingem; JS `track` respektuje souhlas (v JSON configu je stav).
- Pest test podle „Hotovo když“, celá sada `vendor/bin/pest` projde.
- `vendor/bin/pint --dirty --format agent`.

## Po dokončení
Stav v `.ai/tasks/README.md`, shrnutí: co se změnilo, co jsi rozhodl sám, co chybí. Necommitovat.

## Shrnutí
`CookieConsent::event()` drží událost do dalšího vykreslení lišty. Vypíše se jednou a jen při povolené kategorii, jinak se zahodí. Google Ads přidá konverzi podle štítku. Sklik volá `SEM('updateUserData')` jen když aplikace předá osobní pole, a do `SEM('track')` je nedá. Necommitováno.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** hotovo
- **Co je hotové:** Aplikace pošle událost (registrace, nákup, předplatné) a balíček ji předá do dataLayer nebo do značky jen tehdy, když to souhlas dovoluje.
- **Odchylky:** nesoulad — stav v README je hotovo, commit `^011:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
