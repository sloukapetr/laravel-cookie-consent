# 013 – README, CHANGELOG a přechod z verze 1

Stav: hotovo | Větev: 2.x | Pořadí: po 012

## Cíl
Dokumentace verze 2: instalace, ukázkový config, oba způsoby vykreslení, služby, Consent Mode, brána událostí, záznam souhlasů, extend() a přechod z 1.x.

## Kontext
- README nesmí obsahovat reálná ID, domény ani názvy konkrétních webů. Hosty `example.test`.
- Zdroj rozhodnutí: zadání pro v2 (Petr, 9. 12. 2026) a projektový dokument „Marketing – měření, souhlas a konverze (návrh)“, body 3.2, 3.10 a 5. Fakta o dnešním kódu ověř v repozitáři.

## Kroky
1. README: požadavky, instalace (`composer require`, publikace configu, CSS a JS, migrace), ukázkový config se dvěma weby na `example.test` a `shop.example.test`, `@cookieConsentHead` a `@cookieConsentBanner`, Livewire varianta, `<x-cookie-consent::settings-link />`, kategorie a mapování na signály, služby a jejich config, režim basic vs. advanced (advanced je vědomá výjimka webu), varování GTM + přímé Analytics (dvojí počítání), Meta revoke/grant, Sklik consent, brána událostí s příkladem nákupu, záznam souhlasů a prune, `extend()` s příkladem vlastní služby, JS API a události, přizpůsobení vzhledu (CSS proměnné, publikace views), CSP nonce.
2. Výslovně: balíček neimplementuje Conversions API, Marketing API ani Sklik API a sám neposílá osobní údaje.
3. `UPGRADE.md`: z 1.x na 2.0 (jmenný prostor, config `cookieconsent.php` → `cookie-consent.php`, direktivy, zrušený Hotjar a callback registrace, Livewire komponenta, souhlasy z v1 neplatí a lišta se ukáže znovu).
4. `CHANGELOG.md` s verzí 2.0.0 (bez data vydání, to doplní Petr).

## Nedělat
- Nesahat na aplikaci it-elektro ani jinou aplikaci. Pracuje se jen v repozitáři balíčku.
- Žádná reálná ID, domény, názvy firem, texty ani služby konkrétního webu v kódu, testech, README ani ukázkovém configu. Hosty jen `example.test` (a `*.example.test`), ID z `env()`, v testech smyšlené hodnoty (`GTM-TEST123`, `G-TEST123`).
- Nestavět Meta Conversions API, Marketing API, Business Extension, Sklik API ani odesílání e-mailu, telefonu nebo adresy.
- Necommitovat, dokud o to Petr neřekne.

## Hotovo když
- README obsahuje všechny části z kroku 1 a příklady jsou platné (zkopírovaný ukázkový config projde testem načtení).
- Test: ukázkový config z README (uložený jako fixture) se načte a vybere web pro `example.test`.
- `grep` přes repozitář nenajde reálnou doménu ani ID (seznam zakázaných řetězců dodá Petr, do té doby aspoň `it-elektro`, `ridimto`, `GTM-` kromě `GTM-TEST`, `G-` kromě `G-TEST`).
- Pest test podle „Hotovo když“, celá sada `vendor/bin/pest` projde.
- `vendor/bin/pint --dirty --format agent`.

## Po dokončení
Stav v `.ai/tasks/README.md`, shrnutí: co se změnilo, co jsi rozhodl sám, co chybí. Necommitovat.

## Shrnutí
README popisuje instalaci, dva weby na `example.test`, direktivy, služby, Consent Mode, SEM, události, log a `extend()`. `UPGRADE.md` a `CHANGELOG.md` jsou pro 2.0.0 bez data vydání. Ukázkový config z README je ve fixture a test ho načte. Necommitováno.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** hotovo
- **Co je hotové:** Dokumentace verze 2: instalace, ukázkový config, oba způsoby vykreslení, služby, Consent Mode, brána událostí, záznam souhlasů, extend() a přechod z 1.x.
- **Odchylky:** nesoulad — stav v README je hotovo, commit `^013:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
