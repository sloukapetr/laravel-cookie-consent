# 005 – Uložení volby: POST, Livewire a mazání cookies při odvolání

Stav: hotovo | Větev: 2.x | Pořadí: po 004

## Cíl
Volbu jde uložit obyčejným formulářem (funguje bez JavaScriptu) i přes Livewire. Odvolání kategorie smaže cookies, které k ní služby hlásí.

## Kontext
- Livewire je jen volitelné (`suggest`). Bez Livewire musí vše fungovat přes POST.
- Služby hlásí své cookies (název nebo prefix, např. `_ga`, `_ga_*`) v úkolu 008.
- Zdroj rozhodnutí: zadání pro v2 (Petr, 9. 12. 2026) a projektový dokument „Marketing – měření, souhlas a konverze (návrh)“, body 3.2, 3.10 a 5. Fakta o dnešním kódu ověř v repozitáři.

## Kroky
1. Jedna routa místo dnešních šesti v `routes/web.php`: `POST /cookie-consent` (prefix a middleware `web` z configu, jméno `cookie-consent.store`), CSRF. Vstup: `action` (`accept_all`, `reject_all`, `save`), `categories[]`.
2. Odpověď: bez `Accept: application/json` redirect zpět (`back()`), s JSON vrátí nový stav (rozhodnutí, kategorie, signály, seznam cookies ke smazání, skripty k vložení).
3. Odvolání: když kategorie byla povolená a teď není, server pošle expirované cookies (`Set-Cookie` s minulostí) pro všechny cookies, které k ní služby hlásí, na doméně webu i na nadřazené doméně (kvůli `_ga` na `.example.test`).
4. Livewire komponenta `cookie-consent` (registrovat jen když je Livewire nainstalované) se stejným view a stejnou logikou (společná akce, ne zdvojený kód). Po uložení pošle událost do prohlížeče, kterou zpracuje JS z úkolu 010.
5. Rate limit routy (např. 30 za minutu na IP), ať nejde zahltit log z úkolu 012.

## Nedělat
- Nesahat na aplikaci it-elektro ani jinou aplikaci. Pracuje se jen v repozitáři balíčku.
- Žádná reálná ID, domény, názvy firem, texty ani služby konkrétního webu v kódu, testech, README ani ukázkovém configu. Hosty jen `example.test` (a `*.example.test`), ID z `env()`, v testech smyšlené hodnoty (`GTM-TEST123`, `G-TEST123`).
- Nestavět Meta Conversions API, Marketing API, Business Extension, Sklik API ani odesílání e-mailu, telefonu nebo adresy.
- Necommitovat, dokud o to Petr neřekne.

## Hotovo když
- Testy: POST accept_all, reject_all a save uloží cookie a přesměruje zpět; JSON vrací signály; odvolání marketingu vrátí expirované cookies služby; necessary nejde vypnout; bez CSRF 419; Livewire komponenta (test jen když je Livewire v dev závislostech) ukládá stejně.
- Pest test podle „Hotovo když“, celá sada `vendor/bin/pest` projde.
- `vendor/bin/pint --dirty --format agent`.

## Po dokončení
Stav v `.ai/tasks/README.md`, shrnutí: co se změnilo, co jsi rozhodl sám, co chybí. Necommitovat.

## Shrnutí
`POST /cookie-consent` ukládá `accept_all`, `reject_all` a `save`. Bez JSON přesměruje zpět, s JSON vrátí signály, skripty a cookies ke smazání. Odvolání kategorie expiruje cookies služby na hostu i na nadřazené doméně. CSRF je na routě vždy. Livewire komponenta `cookie-consent` volá stejné uložení. Necommitováno.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** hotovo
- **Co je hotové:** Volbu jde uložit obyčejným formulářem (funguje bez JavaScriptu) i přes Livewire. Odvolání kategorie smaže cookies, které k ní služby hlásí.
- **Odchylky:** nesoulad — stav v README je hotovo, commit `^005:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
