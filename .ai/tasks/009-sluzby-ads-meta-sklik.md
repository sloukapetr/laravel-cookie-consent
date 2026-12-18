# 009 – Služby: Google Ads, Meta Pixel a Sklik

Stav: hotovo | Větev: 2.x | Pořadí: po 008

## Cíl
Reklamní služby v kategorii marketing, každá s ohledem na souhlas podle dokumentace provozovatele.

## Kontext
- Meta: dokumentace https://developers.facebook.com/docs/meta-pixel/implementation/gdpr/ (consent revoke a grant).
- Sklik je Seznam Event Measurement (SEM), ne starý retargeting. Skript `https://l.seznam.cz/sul.js?id={sem_id}`, jedno SEM ID na účet. Události `SEM('track', …)`, souhlas `SEM('updateConsent', { consent_mode })`, osobní údaje jen `SEM('updateUserData', …)`. Dokumentace: https://napoveda.sklik.cz/en/tracking-scripts/seznam-event-measurement-sem/ a souhlas https://napoveda.sklik.cz/en/tracking-scripts/seznam-event-measurement-sem/configuration-sem/consent-management/.
- Zdroj rozhodnutí: zadání pro v2 (Petr, 9. 12. 2026) a projektový dokument „Marketing – měření, souhlas a konverze (návrh)“, body 3.2, 3.10 a 5. Fakta o dnešním kódu ověř v repozitáři.

## Kroky
1. `google_ads`: gtag.js s `config` na `AW-…` ID z configu, kategorie marketing, cookies `_gcl_*`. Štítky konverzí (`conversion_label` nebo mapa událost → štítek) z configu pro bránu událostí (úkol 011).
2. `meta_pixel`: kategorie marketing. Kód pixelu vždy s `fbq('consent','revoke')` před `fbq('init', id)`. Po povolení marketingu `fbq('consent','grant')` a `PageView`. Při odvolání `fbq('consent','revoke')`. Cookies `_fbp`, `_fbc`.
3. `sklik`: kategorie marketing, config `sem_id` (prázdné ID službu vypne). Skript je `https://l.seznam.cz/sul.js?id={sem_id}`. Volba `load`: `after_consent` (výchozí) vloží `sul.js` až po souhlasu s marketingem. `always` vloží `sul.js` i bez souhlasu. V obou variantách hned po skriptu `SEM('updateConsent', { consent_mode })` se signály z úkolu 003 (bez souhlasu reklamní `denied`) a pak `SEM('track', 'PageView')`. Po povolení marketingu `updateConsent` s reklamními signály `granted`. Při odvolání marketingu znovu `updateConsent` s reklamními signály `denied`. Cookies, které služba hlásí: `sid`, `udid`.
4. E-mail, telefon ani adresu žádná služba sama neposílá. `SEM('updateUserData', …)` se zavolá jen když údaje předá aplikace (brána v úkolu 011). Starý `rc.js`, `retargetingHit`, `conversionHit` ani `clearIdentities` nedělat.

## Nedělat
- Nesahat na aplikaci it-elektro ani jinou aplikaci. Pracuje se jen v repozitáři balíčku.
- Žádná reálná ID, domény, názvy firem, texty ani služby konkrétního webu v kódu, testech, README ani ukázkovém configu. Hosty jen `example.test` (a `*.example.test`), ID z `env()`, v testech smyšlené hodnoty (`GTM-TEST123`, `G-TEST123`).
- Nestavět Meta Conversions API, Marketing API, Business Extension, Sklik API ani odesílání e-mailu, telefonu nebo adresy.
- Necommitovat, dokud o to Petr neřekne.

## Hotovo když
- Testy: Meta má `revoke` před `init`; s marketingem `grant`; Sklik `load: after_consent` bez souhlasu `sul.js` nevloží a se souhlasem marketingu vloží `sul.js`, `updateConsent` s reklamními signály `granted` a `SEM('track', 'PageView')`; Sklik `load: always` vloží `sul.js` i bez souhlasu a `updateConsent` s reklamními signály `denied`; po souhlasu `granted`; odvolání marketingu v obou variantách vrátí `updateConsent` s `denied`; v HTML není `rc.js` ani `conversionHit`; Google Ads jen s marketingem; odvolání marketingu vrátí v JSON configu JS pro Meta revoke a SEM `updateConsent`.
- Pest test podle „Hotovo když“, celá sada `vendor/bin/pest` projde.
- `vendor/bin/pint --dirty --format agent`.

## Po dokončení
Stav v `.ai/tasks/README.md`, shrnutí: co se změnilo, co jsi rozhodl sám, co chybí. Necommitovat.

## Shrnutí
Google Ads jen s marketingem. Meta volá `revoke` před `init` a `grant` až po souhlasu. Sklik je SEM (`sul.js`, `sem_id`): `after_consent` čeká na marketing, `always` načte skript hned se signály denied. Odvolání vrací `updateConsent` s denied. `rc.js` ani `conversionHit` v kódu nejsou. Necommitováno.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** hotovo
- **Co je hotové:** Reklamní služby v kategorii marketing, každá s ohledem na souhlas podle dokumentace provozovatele.
- **Odchylky:** nesoulad — stav v README je hotovo, commit `^009:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
