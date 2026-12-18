# Pokyny pro AI – laravel-cookie-consent

| Kde | Co | Kdo čte |
|---|---|---|
| `tasks/NNN-*.md` a `tasks/README.md` | zadání a jejich přehled, jeden úkol = jeden commit | Cursor |
| `bugs/README.md` | **chyby a jejich stav** (`BNNN`), podrobnosti v `bugs/BNNN-*.md` | všichni; zapisuje Claude, Cursor i Petr |

Balíček je obecný a používají ho aplikace ŘídímTo a it-elektro (workspace `C:\laragon\www\ridimto__it-elektro.code-workspace`). Zadání a pravidla píše chat v projektu „ŘídímTo + it-elektro“ (Claude), kód píše Cursor.

## Úkoly a chyby
- **Úkol** (`tasks/`) = co se má udělat. **Chyba** (`bugs/`) = co nefunguje, jak má. Obojí má vlastní přehled se stavem.
- Chyba balíčku nalezená v aplikaci se zapíše sem a v aplikaci jen odkazem (`laravel-cookie-consent BNNN`). Pravidla, stavy a závažnost jsou v hlavičce `bugs/README.md`.
- Oprava chyby je vždy úkol s „Opravuje BNNN“ v Kontextu a `(BNNN)` v commitu, vydání nové verze s opravou v CHANGELOG. Po dokončení úkolu Cursor přepne chybu na `opraveno` a doplní úkol a verzi.
- Cursor, který při úkolu narazí na chybu mimo jeho rozsah, ji zapíše (stav `nová`) a neopravuje.

## Zpráva pro Clauda
- Po dokončení úkolu, nebo když se zastavíš, připiš na konec jeho souboru `.ai/tasks/NNN-*.md` sekci `## Zpráva pro Clauda` a dej ji do commitu úkolu (při zastavení do commitu `NNN: zastaveno – zpráva pro Clauda`, jen soubor zadání, a push).
- Obsah v bodech, krátce: **stav** (hotovo / zastaveno), **co je hotové**, **odchylky** od zadání nebo návrhu a proč, **otázky pro Petra**, **nové chyby** (`BNNN`), **commit** (hash).
- Claude zprávu čte sám při kontrole bloku. Petr nic nepřeposílá.
