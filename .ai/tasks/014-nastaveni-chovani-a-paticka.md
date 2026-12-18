# 014 – Otevřené nastavení: skrytá horní tlačítka a patička s volbami

Stav: čeká | Větev: 2.x | Pořadí: po 013

## Cíl
Po kliknutí na „Nastavení“ se lišta přepne do režimu nastavení: horní řada tlačítek (Odmítnout vše, Nastavení, Přijmout vše) zmizí a pod kartami kategorií je patička se třemi tlačítky **Odmítnout vše · Přijmout vše · Uložit volbu**. Karty kategorií jsou v samostatném divu, patička pod nimi, i když je kategorie jen jedna.

## Kontext
- Soubory: `resources/views/banner.blade.php`, `resources/css/cookie-consent.css`, `resources/js/cookie-consent.js`, testy v `tests/Feature`.
- Dnes je „Uložit volbu“ přímé dítě mřížky `.cookie-consent__details` (CSS řádek „Uložit volbu je další buňka mřížky“), takže při jedné kategorii stojí vedle karty uprostřed prázdného místa. Horní tlačítka zůstávají viditelná a „Nastavení“ funguje jako přepínač.
- Odmítnout vše musí zůstat stejně snadné jako Přijmout vše (stejný styl `.cookie-consent__choice`, ve stejné řadě) – proto se v režimu nastavení nepřesouvá jen „Uložit“, ale všechny tři volby do patičky.
- Lišta má dvě varianty: Livewire (`$livewire`, `wire:click="rejectAll"`/`acceptAll`, `wire:submit.prevent="save"`) a čistý formulář (`name="action" value="reject_all|accept_all|save"`). Patička musí mít obě, stejně jako horní řada.

## Kroky
1. **View.** Uvnitř `#cookie-consent-settings` (`.cookie-consent__details`):
   - `<div class="cookie-consent__categories">` se všemi `fieldset.cookie-consent__category`,
   - pod ním `<div class="cookie-consent__footer">` s tlačítky v pořadí Odmítnout vše, Přijmout vše, Uložit volbu. Odmítnout a Přijmout ve variantě Livewire `type="button"` s `wire:click`, ve formulářové `type="submit"` s `name="action"`. Uložit beze změny.
   - Texty z existujících klíčů `reject`, `accept`, `save`. Nové překlady nejsou potřeba.
2. **CSS.**
   - `.cookie-consent__details` už není mřížka karet: `display: flex; flex-direction: column; gap: 0.75rem`. Mřížka karet (`repeat(auto-fit, minmax(16rem, 1fr))`) se přesune na `.cookie-consent__categories`.
   - `.cookie-consent__footer`: flex, `flex-wrap: wrap`, `gap: 0.5rem`, `justify-content: flex-end`.
   - Smazat pravidla `.cookie-consent__details > .cookie-consent__choice` (desktop i mobil).
   - Režim nastavení: `.cookie-consent[data-cookie-consent-open] .cookie-consent__actions { display: none; }`.
   - Mobil (≤ 640px): patička jako mřížka 2 sloupce, Uložit volbu přes celou šířku v prvním řádku, Odmítnout a Přijmout pod ním vedle sebe; tlačítka `width: 100%`.
   - Oddělovací čára `border-top` nad nastavením zůstává.
3. **JS.** Jedna funkce pro otevření/zavření (použije ji klik na Nastavení, `CookieConsent.open()`, událost `cookie-consent:open-settings` i Escape):
   - otevřít: `panel.hidden = false`, na `.cookie-consent` atribut `data-cookie-consent-open`, `aria-expanded="true"` na tlačítku Nastavení, fokus na první zaškrtávací pole, které není `disabled`; pokud žádné není, na tlačítko Uložit volbu,
   - zavřít (Escape): opak, fokus zpět na tlačítko Nastavení,
   - Nastavení už není přepínač – klik vždy otevírá (zavřené tlačítko stejně v režimu nastavení není vidět).
   - `setOpen()` a `closeBanner()` sjednotit s touto funkcí, aby po uložení a znovuotevření lišty (odkaz `data-cookie-consent-open`) nezůstal starý stav.
4. **Bez JavaScriptu.** `<noscript>` styl rozšířit: nastavení vidět a horní `.cookie-consent__actions` skrýt (volby jsou v patičce, takže se nic neduplikuje).
5. **Livewire.** Ověřit, že atribut `data-cookie-consent-open` a `hidden` na panelu přežije morph Livewire (např. přidat `wire:ignore.self` na kořen lišty nebo panel, pokud by se stav ztrácel). Rozhodnutí popsat ve shrnutí.

## Nedělat
- Neměnit logiku ukládání, kategorie, signály, cookies ani endpoint.
- Nepřidávat nové překladové klíče ani nastavení do configu.
- Nedávat tlačítko Nastavení jako `disabled` – v režimu nastavení je celá horní řada skrytá.
- Nesahat na aplikace ŘídímTo ani it-elektro. Žádné reálné domény ani ID.
- Necommitovat, dokud o to Petr neřekne.

## Hotovo když
- Pest (render view, obě varianty `livewire` true/false):
  - kategorie jsou uvnitř `.cookie-consent__categories`, patička `.cookie-consent__footer` je až za ním a obsahuje tři tlačítka ve správném pořadí,
  - formulářová varianta: patička má `value="reject_all"`, `value="accept_all"`, `value="save"`; Livewire varianta: `wire:click="rejectAll"`, `wire:click="acceptAll"` a submit,
  - `noscript` obsahuje skrytí `.cookie-consent__actions`,
  - CSS soubor neobsahuje `.cookie-consent__details > .cookie-consent__choice` a obsahuje `[data-cookie-consent-open] .cookie-consent__actions`.
- Ruční kontrola (Petr, `local.ridimto.cz` po `composer update` balíčku): klik na Nastavení → horní tlačítka zmizí, pod kartou je vpravo řada Odmítnout vše · Přijmout vše · Uložit volbu; Escape vrátí původní lištu; každé ze tří tlačítek uloží a lištu zavře; mobil 375 px vypadá podle kroku 2.
- Celá sada `vendor/bin/pest` projde, `vendor/bin/pint --dirty --format agent`.

## Ruční kroky pro Petra
- Po dokončení v ŘídímTo aktualizovat balíček a znovu sestavit CSS (pokud je CSS balíčku importované do Vite) a vizuálně zkontrolovat.

## Po dokončení
Stav v `.ai/tasks/README.md`, shrnutí: co se změnilo, co jsi rozhodl sám (hlavně Livewire morph), co chybí. Necommitovat.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** hotovo (necommitnuto)
- **Co je hotové:** Po kliknutí na „Nastavení“ se lišta přepne do režimu nastavení: horní řada tlačítek (Odmítnout vše, Nastavení, Přijmout vše) zmizí a pod kartami kategorií je patička se třemi tlačítky Odmítnout vše · Přijmout vše · Uložit volbu. Karty kategorií jsou v samostatném divu, patička pod nimi, i když je kategorie jen jedna. Commity: 014: Oprava CSS, kategorie a patička pod sebou; 014: Otevřené nastavení se skrytými horními tlačítky a patičkou s volbami.
- **Odchylky:** README má stav „hotovo (necommitnuto)“, v gitu jsou commity `61fb7bd` a `a0ac754` (doplněno zpětně)
- **Commit:** 61fb7bd 014: Oprava CSS, kategorie a patička pod sebou; a0ac754 014: Otevřené nastavení se skrytými horními tlačítky a patičkou s volbami
