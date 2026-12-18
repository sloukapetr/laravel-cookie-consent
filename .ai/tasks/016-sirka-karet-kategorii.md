# 016 – Nastavení cookies: šířka karet, rozložení tlačítek, texty a vzhled

Stav: todo | Verze 2.0.9 | Hlášení Petra 18. 12. 2026 (ŘídímTo lokálně, širokoúhlý monitor)

## Cíl
Nastavení cookies vypadá upraveně na každém monitoru, tlačítka mají logické pořadí a pravdivé texty. Petr 18. 12.: „vypadá to hrozně“.

V otevřeném nastavení cookies mají karty kategorií rozumnou šířku i tehdy, když je kategorie jen jedna (např. jen „Nezbytné“, když aplikace měření vypne). Na širokém monitoru se jedna karta neroztáhne přes celou lištu.

## Příčina
`.cookie-consent__categories` má `grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr))`. `auto-fit` zahodí prázdné sloupce, takže jediná karta dostane celou šířku formuláře (`--cookie-consent-max-width: 72rem`).

## Kroky
1. `resources/css/cookie-consent.css`: `auto-fit` → `auto-fill` a horní mez šířky karty přes novou proměnnou `--cookie-consent-category-max-width` (výchozí `24rem`): `repeat(auto-fill, minmax(16rem, min(1fr, var(--cookie-consent-category-max-width))))`, případně `max-width` na `.cookie-consent__category`. Karty zarovnané vlevo, patička s tlačítky dál vpravo pod nimi.
2. Na telefonu (< 640 px) beze změny – karty přes celou šířku pod sebou.
3. Proměnnou popsat v README (přizpůsobení vzhledu) a v CHANGELOG.
4. Test (snapshot vygenerovaného CSS nebo render view) a ruční kontrola 2560, 1440 a 390 px s 1 a se 3 kategoriemi.

5. **Tlačítka v patičce nastavení:** vlevo **Uložit volbu** (uloží zaškrtnuté kategorie, styl sekundární/obrysový), vpravo **Jen nezbytné** a **Přijmout vše** se stejnou vizuální vahou (stejná velikost i styl – doporučení ÚOOÚ, odmítnutí nesmí být méně výrazné než souhlas). Na telefonu pod sebou: Přijmout vše, Jen nezbytné, Uložit volbu.
6. **Pravdivé texty:** „Odmítnout vše“ není pravda, nezbytné cookies se ukládají vždy. Výchozí překlad `reject`: cs **„Jen nezbytné“**, en **„Necessary only“**; stejně na první vrstvě lišty. Aplikace může text přepsat publikovaným překladem. Popisek u kategorie Nezbytné: „Vždy zapnuté – bez nich web nefunguje.“ a přepínač zablokovaný s ikonou zámku.
7. **Vzhled karet a lišty:** karty s jasným nadpisem a přepínačem (switch) vpravo místo zaškrtávátka vlevo, popis kategorie a rozbalitelný seznam služeb a cookies (název, poskytovatel, doba platnosti) pod ním; větší vnitřní okraje, zaoblení a jemný stín přes proměnné (`--cookie-consent-radius`, `--cookie-consent-surface`, nová `--cookie-consent-card-shadow`). Žádné pevné barvy – všechno přes proměnné, ať aplikace navážou na své téma (ŘídímTo a it-elektro je napojí na tokeny daisyUI v publikovaném CSS/proměnných, popsat v README).
8. Snímky před/po (2560, 1440, 390 px; 1 a 3 kategorie; světlý a tmavý motiv) do zprávy v zadání.

9. **Kontrola proti doporučení ÚOOÚ (uoou.gov.cz → Q&A Cookies, ověřeno 18. 12. 2026):** souhlas i odmítnutí ve stejné vrstvě a stejně viditelné (velikost i barva, žádné zvýraznění jen u souhlasu); lišta nesmí bránit v používání webu; zavření bez volby není souhlas – otevřené nastavení (velký panel) dostane prvek pro zavření bez uložení (křížek / Zavřít), netechnické cookies zůstanou vypnuté; žádné předzaškrtnuté kategorie; u kategorií účel a příjemci (služby), doba uložení dostupná; odkaz „Nastavení cookies“ v patičce (odvolání stejně snadné jako udělení); platnost souhlasu 12 měsíců, po odmítnutí se neptat aspoň 6 měsíců (dnes `accepted_days` 365, `rejected_days` 180 – ponechat); texty česky. Co balíček nesplňuje, oprav a napiš do zprávy.

## Otázka pro Petra
- Text tlačítka odmítnutí: Petr chce „Jen nezbytné“ (nezbytné se ukládají vždy). ÚOOÚ ve svých materiálech používá „Odmítnout vše“ a v jednom případě (MPO) řešil lištu s tlačítky „Pouze nezbytné“ a „Přijmout všechny“. Varianta, která je pravdivá a zároveň jasně říká odmítnutí: **„Odmítnout volitelné“**. Cursor použije „Jen nezbytné“, pokud Petr neurčí jinak – text jde v aplikaci přepsat překladem.

## Hotovo, když
- Jedna kategorie na 2560 px má šířku nejvýš 24 rem, tři kategorie vedle sebe, na telefonu pod sebou.
- Test: tlačítko `reject` má výchozí text „Jen nezbytné“ / „Necessary only“; Jen nezbytné a Přijmout vše mají stejné třídy; Uložit volbu je v patičce vlevo.
- `composer test` projde, tag `v2.0.9`, push.

## Po dokončení
- Stav v README na hotovo, commit `016: Nastavení cookies – šířka, tlačítka, texty a vzhled`, push, tag. V aplikacích (ŘídímTo, it-elektro) pak jen `composer update sloukapetr/laravel-cookie-consent`.
