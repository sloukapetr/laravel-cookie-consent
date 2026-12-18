# 016 – Nastavení cookies: šířka karet, rozložení tlačítek, texty a vzhled

Stav: hotovo | Verze 2.0.9 | Hlášení Petra 18. 12. 2026 (ŘídímTo lokálně, širokoúhlý monitor)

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

5. **Tlačítka v patičce nastavení:** vlevo **Uložit volbu** (uloží zaškrtnuté kategorie, styl sekundární/obrysový), vpravo **Odmítnout vše** a **Přijmout vše** se stejnou vizuální vahou (stejná velikost i styl – doporučení ÚOOÚ, odmítnutí nesmí být méně výrazné než souhlas). Na telefonu pod sebou: Přijmout vše, Odmítnout vše, Uložit volbu.
6. **Texty:** výchozí překlad `reject` zůstává cs **„Odmítnout vše“**, en **„Reject all“** (doporučení ÚOOÚ, viz Rozhodnutí). Text lišty doplní, že nezbytné cookies se ukládají vždy. Popisek u kategorie Nezbytné: „Vždy zapnuté – bez nich web nefunguje.“ a přepínač zablokovaný s ikonou zámku.
7. **Vzhled karet a lišty:** karty s jasným nadpisem a přepínačem (switch) vpravo místo zaškrtávátka vlevo, popis kategorie a rozbalitelný seznam služeb a cookies (název, poskytovatel, doba platnosti) pod ním; větší vnitřní okraje, zaoblení a jemný stín přes proměnné (`--cookie-consent-radius`, `--cookie-consent-surface`, nová `--cookie-consent-card-shadow`). Žádné pevné barvy – všechno přes proměnné, ať aplikace navážou na své téma (ŘídímTo a it-elektro je napojí na tokeny daisyUI v publikovaném CSS/proměnných, popsat v README).
8. Snímky před/po (2560, 1440, 390 px; 1 a 3 kategorie; světlý a tmavý motiv) do zprávy v zadání.

9. **Kontrola proti doporučení ÚOOÚ (uoou.gov.cz → Q&A Cookies, ověřeno 18. 12. 2026):** souhlas i odmítnutí ve stejné vrstvě a stejně viditelné (velikost i barva, žádné zvýraznění jen u souhlasu); lišta nesmí bránit v používání webu; zavření bez volby není souhlas – otevřené nastavení (velký panel) dostane prvek pro zavření bez uložení (křížek / Zavřít), netechnické cookies zůstanou vypnuté; žádné předzaškrtnuté kategorie; u kategorií účel a příjemci (služby), doba uložení dostupná; odkaz „Nastavení cookies“ v patičce (odvolání stejně snadné jako udělení); platnost souhlasu 12 měsíců, po odmítnutí se neptat aspoň 6 měsíců (dnes `accepted_days` 365, `rejected_days` 180 – ponechat); texty česky. Co balíček nesplňuje, oprav a napiš do zprávy.

10. **Zjištěno na local.ridimto.cz 18. 12. (široký monitor 1568 px):** nastavení je jen jedna karta Nezbytné přes celou šířku; tři oranžová tlačítka vpravo stejně (i Uložit volbu); chybí křížek. Text lišty slibuje měření a reklamu, ale když aplikace nemá zapnuté volitelné kategorie, nastavení je nenabízí – text lišty se má sestavit jen z kategorií, které jsou opravdu zapnuté (bez měření a reklamy jen „Používáme jen nezbytné cookies“ a bez tlačítek Odmítnout/Přijmout, jen Rozumím/Zavřít). Tabulka cookies uvnitř karty: řádky čitelně (název, účel, doba), na mobilu pod sebou.

## Rozhodnutí Petra (18. 12. 2026)
- Text tlačítka odmítnutí podle ÚOOÚ: cs **„Odmítnout vše“**, en **„Reject all“** (dnešní překlad zůstává, neměnit na „Jen nezbytné“). Nezbytné cookies se ukládají i tak – vysvětlí to text lišty a karta „Nezbytné“ se zamčeným přepínačem.

## Hotovo, když
- Jedna kategorie na 2560 px má šířku nejvýš 24 rem, tři kategorie vedle sebe, na telefonu pod sebou.
- Test: tlačítko `reject` má text „Odmítnout vše“ / „Reject all“; Odmítnout vše a Přijmout vše mají stejné třídy; Uložit volbu je v patičce vlevo.
- `composer test` projde, tag `v2.0.9`, push.

## Po dokončení
- Stav v README na hotovo, commit `016: Nastavení cookies – šířka, tlačítka, texty a vzhled`, push, tag. V aplikacích (ŘídímTo, it-elektro) pak jen `composer update sloukapetr/laravel-cookie-consent`.

## Zpráva pro Clauda
- **Stav:** hotovo
- **Co je hotové:** Karty kategorií mají strop 24 rem a drží se vlevo. Tři karty jsou vedle sebe, na 390 px pod sebou přes celou šířku. Uložit volbu je v patičce vlevo (obrys), Odmítnout vše a Přijmout vše vpravo se stejnou třídou. Na telefonu pořadí Přijmout vše, Odmítnout vše, Uložit volbu. Text lišty se skládá jen ze zobrazených kategorií. Jen Nezbytné: „Používáme jen nezbytné cookies…“, tlačítka Rozumím a Zavřít (obě uloží rozhodnutí necessary). Nezbytné má zámek a vypnutý přepínač, popis „Vždy zapnuté – bez nich web nefunguje.“ Služby a cookies jsou rozbalovací, řádky pod sebou (název, účel, poskytovatel, doba); pod 640 px i s popiskem pole. Otevřené nastavení má křížek, který volbu neukládá. Odkaz v patičce bez vlastního textu je „Nastavení cookies“ / „Cookie settings“. Proměnné `--cookie-consent-category-max-width`, `--cookie-consent-card-shadow` a `--cookie-consent-danger` jsou v README. `vendor/bin/pest` 91 testů. Tag `v2.0.9`.
- **Kontrola v prohlížeči** (náhled se stejným CSS, světlý i tmavý motiv): 2560 a 1440 px, 1 kategorie = 384 px (24 rem), vlevo; 3 kategorie = 376 px vedle sebe. 390 px, 1 i 3 kategorie = 358 px pod sebou. Patička na telefonu: Přijmout vše, Odmítnout vše, Uložit volbu.
- **Odchylky:** `minmax(16rem, min(1fr, 24rem))` Chrome zahodí (1fr uvnitř minmax závisí na počtu sloupců a deklarace neplatí). Mřížka je proto `repeat(auto-fit, minmax(min(100%, 16rem), 1fr))` a strop 24 rem je `max-width` karty. Výsledek je stejný: jedna karta se neroztáhne, tři jsou vedle sebe. Čtyři sloupce tabulky se do karty 24 rem nevejdou, řádky jsou pod sebou i na širokém monitoru. Nastavení zůstává i u samých nezbytných cookies, ať jde otevřít seznam. Rozumím a Zavřít u samých nezbytných cookies uloží rozhodnutí necessary (není co přijmout); křížek panelu volbu neukládá.
- **ÚOOÚ:** souhlas a odmítnutí stejná třída a velikost, ve stejné liště; lišta není modal a nezamyká stránku; křížek není souhlas; volitelné kategorie nejsou předzaškrtnuté; u cookies je účel, poskytovatel a doba; odkaz „Nastavení cookies“; platnost 365 / 180 dní beze změny.
- **Otázky pro Petra:** žádné
- **Nové chyby:** žádné
- **Commit:** 016: Nastavení cookies – šířka, tlačítka, texty a vzhled
