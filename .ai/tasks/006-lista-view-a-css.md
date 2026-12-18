# 006 – Lišta: view, CSS, texty a přístupnost

Stav: hotovo | Větev: 2.x | Pořadí: po 005

## Cíl
Nová lišta jako pruh dole, který nebrání v používání webu, se stejně silnými tlačítky Odmítnout a Přijmout. Bez Tailwindu a daisyUI.

## Kontext
- Dnes je lišta modal přes celou stránku (Tailwind, daisyUI, `aria-modal`, zámek scrollu) a „Pouze nezbytné“ je slabší než „Přijmout vše“. Chyba: kategorie bez cookies se ukazuje předem zaškrtnutá (`collect([])->every()` vrací true).
- Požadavky ÚOOÚ a GDPR: nic předem zaškrtnutého, odmítnutí stejně snadné jako souhlas, zavření bez volby není souhlas, odvolání stejně snadné jako udělení.
- Zdroj rozhodnutí: zadání pro v2 (Petr, 9. 12. 2026) a projektový dokument „Marketing – měření, souhlas a konverze (návrh)“, body 3.2, 3.10 a 5. Fakta o dnešním kódu ověř v repozitáři.

## Kroky
1. Blade view `cookie-consent::banner` (publikovatelný), stejný pro POST formulář i Livewire komponentu.
2. Pruh dole: `position: fixed`, `role="region"`, `aria-label`, bez překryvu, bez `aria-modal`, bez zámku scrollu, bez křížku. Neposouvá obsah stránky.
3. První vrstva: nadpis, text (účely a odkaz na zásady podle `policy` webu), tlačítka „Odmítnout vše“, „Nastavení“, „Přijmout vše“. Odmítnout a Přijmout mají stejnou třídu a velikost. Na mobilu pod sebou, pořád stejná váha.
4. Nastavení: rozbalí se v pruhu (bez obnovení). Kategorie s přepínači, necessary zamčená a zapnutá, volitelné nezaškrtnuté, dokud uživatel nerozhodl. Při opětovném otevření ukáže uloženou volbu. U kategorie seznam služeb: název, provozovatel, odkaz na jeho zásady, cookies a jejich platnost (z definice služby). Tlačítko „Uložit volbu“.
5. Na úzké obrazovce pruh nejvýš třetinu výšky okna, podrobnosti se scrollují uvnitř.
6. Přístupnost: fokus viditelný, pořadí tabulátorem logické, popisky přepínačů, `aria-expanded` u Nastavení, Esc sbalí nastavení (souhlas tím nevzniká).
7. CSS v `resources/css/cookie-consent.css` bez Tailwindu, s CSS proměnnými na barvy, písmo, zaoblení a stín. Publikovatelné. Tmavý režim přes `prefers-color-scheme` a třídu nebo atribut z configu.
8. Texty jen cs a en, obecné (žádný název firmy). Text první vrstvy s proměnnou pro název webu z configu webu (`name`).
9. Odkaz „Nastavení cookies“ pro aplikaci: Blade komponenta `<x-cookie-consent::settings-link />`, která lištu znovu otevře (JS událost, bez JS odkaz na stránku s formulářem).
10. Lišta se nevykreslí, když souhlas platí, a když web nemá shodu (úkol 002).

## Nedělat
- Nesahat na aplikaci it-elektro ani jinou aplikaci. Pracuje se jen v repozitáři balíčku.
- Žádná reálná ID, domény, názvy firem, texty ani služby konkrétního webu v kódu, testech, README ani ukázkovém configu. Hosty jen `example.test` (a `*.example.test`), ID z `env()`, v testech smyšlené hodnoty (`GTM-TEST123`, `G-TEST123`).
- Nestavět Meta Conversions API, Marketing API, Business Extension, Sklik API ani odesílání e-mailu, telefonu nebo adresy.
- Necommitovat, dokud o to Petr neřekne.

## Hotovo když
- Testy (HTML): bez souhlasu pruh s `role="region"` a bez `aria-modal`; Odmítnout a Přijmout mají stejnou třídu; volitelné kategorie bez `checked`; s uloženou volbou custom jsou zaškrtnuté uložené; necessary `disabled` a `checked`; odkaz na zásady podle jazyka; s platným souhlasem se pruh nevykreslí; host bez shody nic.
- Pest test podle „Hotovo když“, celá sada `vendor/bin/pest` projde.
- `vendor/bin/pint --dirty --format agent`.

## Po dokončení
Stav v `.ai/tasks/README.md`, shrnutí: co se změnilo, co jsi rozhodl sám, co chybí. Necommitovat.

## Shrnutí
Lišta je spodní pruh `role="region"` bez modalu. Odmítnout a Přijmout mají stejnou třídu. Volitelné kategorie nejsou předem zaškrtnuté, nezbytné je zamčené. Platný souhlas lištu na běžné stránce nevykreslí, stránka nastavení ji otevře znovu s uloženou volbou. Texty jsou cs a en. Necommitováno.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** hotovo
- **Co je hotové:** Nová lišta jako pruh dole, který nebrání v používání webu, se stejně silnými tlačítky Odmítnout a Přijmout. Bez Tailwindu a daisyUI.
- **Odchylky:** nesoulad — stav v README je hotovo, commit `^006:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
