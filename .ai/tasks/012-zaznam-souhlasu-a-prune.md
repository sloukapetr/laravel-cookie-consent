# 012 – Záznam souhlasů a prune

Stav: hotovo | Větev: 2.x | Pořadí: po 011

## Cíl
Volitelný záznam souhlasů do databáze jako doklad podle čl. 7 odst. 1 GDPR a jeho čištění. Ve výchozím stavu vypnutý.

## Kontext
- Payload souhlasu má `id` (UUID, úkol 004). Záznam ho používá, aby šel dohledat konkrétní souhlas.
- Zdroj rozhodnutí: zadání pro v2 (Petr, 9. 12. 2026) a projektový dokument „Marketing – měření, souhlas a konverze (návrh)“, body 3.2, 3.10 a 5. Fakta o dnešním kódu ověř v repozitáři.

## Kroky
1. Publikovatelná migrace `cookie_consent_logs`: `id`, `consent_id` (UUID, index), `site`, `version`, `decision` (`all`, `necessary`, `custom`, `withdraw`), `categories` (json), `ip` (nullable), `user_agent` (nullable, zkrácený na 255), `user_id` (nullable, bez cizího klíče), `created_at` (index).
2. Config `log`: `enabled` (false), `ip` (`none` | `anonymized` | `full`, výchozí `anonymized`: IPv4 poslední oktet na 0, IPv6 /48), `user_agent` (bool, výchozí false), `user_id` (bool, výchozí true), `retention_days` (výchozí 365, aplikace si nastaví vlastní), `connection`, `table`.
3. Zápis při každém uložení volby (POST i Livewire). Odvolání dříve povolené kategorie = `withdraw` s novým stavem. Zápis nesmí shodit uložení volby (chyba DB = log warning).
4. Příkaz `cookie-consent:prune` smaže záznamy starší než `retention_days`. Když je log zapnutý, balíček ho zaregistruje do denního plánu.
5. Model `ConsentLog` pro aplikaci (jen čtení, scope podle webu a `consent_id`).

## Nedělat
- Nesahat na aplikaci it-elektro ani jinou aplikaci. Pracuje se jen v repozitáři balíčku.
- Žádná reálná ID, domény, názvy firem, texty ani služby konkrétního webu v kódu, testech, README ani ukázkovém configu. Hosty jen `example.test` (a `*.example.test`), ID z `env()`, v testech smyšlené hodnoty (`GTM-TEST123`, `G-TEST123`).
- Nestavět Meta Conversions API, Marketing API, Business Extension, Sklik API ani odesílání e-mailu, telefonu nebo adresy.
- Necommitovat, dokud o to Petr neřekne.

## Hotovo když
- Testy: vypnutý log nic nezapíše; zapnutý zapíše při accept, reject, save; anonymizace IPv4 a IPv6; `none` IP neuloží; withdraw při odvolání; prune smaže jen staré; plán obsahuje prune jen při zapnutém logu; chyba DB neshodí uložení volby.
- Pest test podle „Hotovo když“, celá sada `vendor/bin/pest` projde.
- `vendor/bin/pint --dirty --format agent`.

## Po dokončení
Stav v `.ai/tasks/README.md`, shrnutí: co se změnilo, co jsi rozhodl sám, co chybí. Necommitovat.

## Shrnutí
Záznam je ve výchozím stavu vypnutý. Zapnutý zapíše volbu, anonymizuje IP a odvolání označí jako `withdraw`. Chyba databáze uložení volby neshodí. `cookie-consent:prune` maže záznamy starší než `retention_days` (365) a do denního plánu se přidá jen když je log zapnutý. Necommitováno.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** hotovo
- **Co je hotové:** Volitelný záznam souhlasů do databáze jako doklad podle čl. 7 odst. 1 GDPR a jeho čištění. Ve výchozím stavu vypnutý.
- **Odchylky:** nesoulad — stav v README je hotovo, commit `^012:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
