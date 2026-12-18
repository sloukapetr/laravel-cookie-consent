# 003 – Kategorie a mapování na signály Consent Mode

Stav: hotovo | Větev: 2.x | Pořadí: po 002

## Cíl
Kategorie souhlasu jsou jen v configu. Každá volitelná se mapuje na signály Google Consent Mode v2. Z uložených kategorií se dají spočítat signály.

## Kontext
- Výchozí kategorie: `necessary` (vždy zapnutá, nejde odškrtnout), `preferences`, `statistics`, `marketing`.
- Výchozí mapování: necessary → `security_storage`; preferences → `functionality_storage`, `personalization_storage`; statistics → `analytics_storage`; marketing → `ad_storage`, `ad_user_data`, `ad_personalization`.
- Aplikace smí kategorii přidat, odebrat volitelnou nebo změnit mapování.
- Zdroj rozhodnutí: zadání pro v2 (Petr, 9. 12. 2026) a projektový dokument „Marketing – měření, souhlas a konverze (návrh)“, body 3.2, 3.10 a 5. Fakta o dnešním kódu ověř v repozitáři.

## Kroky
1. `categories` v configu: klíč, `required` (jen necessary), `signals` (pole signálů), pořadí. Názvy a popisy v překladech (`cookie-consent::categories.{klic}.title|description`), aplikace je přepíše publikovanými překlady.
2. Web smí v configu omezit, které kategorie ukáže (např. jen necessary a statistics). Kategorie bez jediné služby na webu se v liště ukáže jen když to config povolí (`banner.show_empty_categories`, výchozí false).
3. `ConsentSignals::fromCategories(array $granted): array`: každý známý signál `granted`, když ho mapuje aspoň jedna povolená kategorie, jinak `denied`. Necessary je vždy povolená.
4. Seznam známých signálů: `ad_storage`, `ad_user_data`, `ad_personalization`, `analytics_storage`, `functionality_storage`, `personalization_storage`, `security_storage`. Neznámý signál v configu = výjimka s jasnou zprávou.

## Nedělat
- Nesahat na aplikaci it-elektro ani jinou aplikaci. Pracuje se jen v repozitáři balíčku.
- Žádná reálná ID, domény, názvy firem, texty ani služby konkrétního webu v kódu, testech, README ani ukázkovém configu. Hosty jen `example.test` (a `*.example.test`), ID z `env()`, v testech smyšlené hodnoty (`GTM-TEST123`, `G-TEST123`).
- Nestavět Meta Conversions API, Marketing API, Business Extension, Sklik API ani odesílání e-mailu, telefonu nebo adresy.
- Necommitovat, dokud o to Petr neřekne.

## Hotovo když
- Testy: bez souhlasu jsou reklamní a analytické signály denied a `security_storage` granted; statistics zapne jen `analytics_storage`; marketing zapne všechny tři reklamní; vlastní kategorie s vlastním mapováním; neznámý signál = výjimka; omezení kategorií na webu.
- Pest test podle „Hotovo když“, celá sada `vendor/bin/pest` projde.
- `vendor/bin/pint --dirty --format agent`.

## Po dokončení
Stav v `.ai/tasks/README.md`, shrnutí: co se změnilo, co jsi rozhodl sám, co chybí. Necommitovat.

## Shrnutí
Kategorie mají v configu `signals` (seznam známých signálů). `ConsentSignals::fromCategories()` dá signál `granted`, když ho má aspoň jedna přijatá kategorie, jinak `denied`. Necessary je vždy přijatá, takže `security_storage` je granted i bez volby. Neznámý signál vyhodí `UnknownConsentSignalException`. Web může seznam kategorií omezit. Kategorie bez služby se v liště neukáže, dokud `banner.show_empty_categories` není true. Nezbytná se ukáže vždy. Názvy jsou v cs a en. Pest 19 testů prošlo, Pint taky. Necommitováno.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** hotovo
- **Co je hotové:** Kategorie souhlasu jsou jen v configu. Každá volitelná se mapuje na signály Google Consent Mode v2. Z uložených kategorií se dají spočítat signály.
- **Odchylky:** nesoulad — stav v README je hotovo, commit `^003:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
