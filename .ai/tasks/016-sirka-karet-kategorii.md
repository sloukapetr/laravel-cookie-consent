# 016 – Nastavení cookies: karty kategorií nepřes celou šířku

Stav: todo | Verze 2.0.9 | Hlášení Petra 18. 12. 2026 (ŘídímTo lokálně, širokoúhlý monitor)

## Cíl
V otevřeném nastavení cookies mají karty kategorií rozumnou šířku i tehdy, když je kategorie jen jedna (např. jen „Nezbytné“, když aplikace měření vypne). Na širokém monitoru se jedna karta neroztáhne přes celou lištu.

## Příčina
`.cookie-consent__categories` má `grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr))`. `auto-fit` zahodí prázdné sloupce, takže jediná karta dostane celou šířku formuláře (`--cookie-consent-max-width: 72rem`).

## Kroky
1. `resources/css/cookie-consent.css`: `auto-fit` → `auto-fill` a horní mez šířky karty přes novou proměnnou `--cookie-consent-category-max-width` (výchozí `24rem`): `repeat(auto-fill, minmax(16rem, min(1fr, var(--cookie-consent-category-max-width))))`, případně `max-width` na `.cookie-consent__category`. Karty zarovnané vlevo, patička s tlačítky dál vpravo pod nimi.
2. Na telefonu (< 640 px) beze změny – karty přes celou šířku pod sebou.
3. Proměnnou popsat v README (přizpůsobení vzhledu) a v CHANGELOG.
4. Test (snapshot vygenerovaného CSS nebo render view) a ruční kontrola 2560, 1440 a 390 px s 1 a se 3 kategoriemi.

## Hotovo, když
- Jedna kategorie na 2560 px má šířku nejvýš 24 rem, tři kategorie vedle sebe, na telefonu pod sebou.
- `composer test` projde, tag `v2.0.9`, push.

## Po dokončení
- Stav v README na hotovo, commit `016: Šířka karet kategorií`, push, tag. V aplikacích (ŘídímTo, it-elektro) pak jen `composer update sloukapetr/laravel-cookie-consent`.
