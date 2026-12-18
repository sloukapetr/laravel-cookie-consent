# 004 – Uložený souhlas: šifrovaná cookie s verzí a platností

Stav: hotovo | Větev: 2.x | Pořadí: po 003

## Cíl
Souhlas je jedna šifrovaná cookie pro daný web. Balíček ji umí přečíst, ověřit verzi a platnost a zapsat.

## Kontext
- Dnes: jedna cookie bez verze, odmítnutí má stejnou platnost jako souhlas, lišta se ukáže znovu při každém novém názvu cookie. Tohle se ruší.
- Payload: `v` (consent_version webu), `decision` (`all`, `necessary`, `custom`), `categories` (mapa klíč → bool), `at` (čas), `id` (UUID souhlasu, kvůli záznamu v úkolu 012).
- Platnost: `accepted_days` (výchozí 365), když je zapnutá aspoň jedna volitelná kategorie, jinak `rejected_days` (výchozí 180). Prohlížeče stejně omezují na 400 dní.
- Zdroj rozhodnutí: zadání pro v2 (Petr, 9. 12. 2026) a projektový dokument „Marketing – měření, souhlas a konverze (návrh)“, body 3.2, 3.10 a 5. Fakta o dnešním kódu ověř v repozitáři.

## Kroky
1. Jméno cookie z configu (výchozí `cookie_consent`), volitelně jiné pro web. Doména, `secure`, `same_site` (výchozí Lax) z configu. Šifrování přes Laravel encrypter.
2. `CookieConsentManager`: `current()` vrací `Consent|null`. Neplatný, nečitelný, jiná verze nebo prošlá platnost = `null` (lišta se ukáže znovu).
3. `Consent` (readonly): `decision`, `categories`, `isGranted(string $category)`, `signals()`, `id`, `givenAt`, `expiresAt`.
4. `store(string $decision, array $categories)`: necessary vždy true, neznámé kategorie zahodí, spočítá platnost, vrátí `Consent` a cookie přes `Cookie::queue`.
5. Platnost ukládej do payloadu (`exp`), ne jen do expirace cookie, aby šla ověřit na serveru.
6. Jedna instance služby na request: souhlas se přečte jednou.
7. Volba webu `legacy_cookies` je pole názvů. Při uložení nové volby (`store`) se tyto cookies smažou (`Set-Cookie` s expirací v minulosti), ať už jde o souhlas, odmítnutí nebo vlastní výběr. Prázdné pole nic nemaže.

## Nedělat
- Nesahat na aplikaci it-elektro ani jinou aplikaci. Pracuje se jen v repozitáři balíčku.
- Žádná reálná ID, domény, názvy firem, texty ani služby konkrétního webu v kódu, testech, README ani ukázkovém configu. Hosty jen `example.test` (a `*.example.test`), ID z `env()`, v testech smyšlené hodnoty (`GTM-TEST123`, `G-TEST123`).
- Nestavět Meta Conversions API, Marketing API, Business Extension, Sklik API ani odesílání e-mailu, telefonu nebo adresy.
- Necommitovat, dokud o to Petr neřekne.

## Hotovo když
- Testy: zápis a čtení, jiná verze = null, prošlá platnost = null, odmítnutí má kratší platnost, custom s aspoň jednou volitelnou má delší, necessary nejde vypnout, poškozená cookie = null bez výjimky. Uložení nové volby smaže cookies uvedené v `legacy_cookies` daného webu. Prázdné `legacy_cookies` žádnou cizí cookie nesmaže.
- Pest test podle „Hotovo když“, celá sada `vendor/bin/pest` projde.
- `vendor/bin/pint --dirty --format agent`.

## Po dokončení
Stav v `.ai/tasks/README.md`, shrnutí: co se změnilo, co jsi rozhodl sám, co chybí. Necommitovat.

## Shrnutí
`CookieConsent::store()` zapíše šifrovanou cookie (`Crypt::encryptString`) s `id`, verzí, rozhodnutím, kategoriemi, časem a `exp`. `current()` ji přečte jednou za request. Jiná verze, prošlá platnost nebo poškozená hodnota znamená žádný souhlas. Odmítnutí platí 180 dní, souhlas s volitelnou kategorií 365. Nezbytné nejde vypnout. `legacy_cookies` se při nové volbě smažou. Pest prošel, Pint taky. Necommitováno.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** hotovo
- **Co je hotové:** Souhlas je jedna šifrovaná cookie pro daný web. Balíček ji umí přečíst, ověřit verzi a platnost a zapsat.
- **Odchylky:** nesoulad — stav v README je hotovo, commit `^004:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
