# 008 – Služby: rozhraní, extend(), Google Tag Manager a Google Analytics

Stav: hotovo | Větev: 2.x | Pořadí: po 007

## Cíl
Společný základ služeb a vlastní služby přes `extend()`. Dvě služby Googlu: Tag Manager a přímé Analytics.

## Kontext
- Služba má: klíč, kategorii (nebo „jakákoli volitelná“ u GTM), skript pro `<head>` (a případně `<noscript>` za `<body>`), seznam cookies (jména nebo prefixy, platnost, popis), název a provozovatele pro lištu, odkaz na zásady provozovatele, JS při povolení a při odvolání.
- ID jen z configu webu (`sites.{web}.services.{sluzba}.id`). Prázdné ID službu vypne.
- Zdroj rozhodnutí: zadání pro v2 (Petr, 9. 12. 2026) a projektový dokument „Marketing – měření, souhlas a konverze (návrh)“, body 3.2, 3.10 a 5. Fakta o dnešním kódu ověř v repozitáři.

## Kroky
1. Rozhraní `Service` a abstraktní `BaseService` (config, `enabled()`, `category()`, `cookies()`, `headHtml()`, `bodyHtml()`, `onGrant()`, `onRevoke()`).
2. `CookieConsent::extend('nazev', fn (array $config) => new MojeSluzba($config))` a použití v configu webu klíčem `nazev`. Neznámý klíč v configu = výjimka s jasnou zprávou.
3. `google_tag_manager`: načte se, jakmile je povolená aspoň jedna volitelná kategorie (o zbytku rozhodují signály). `load: immediate` = advanced (úkol 007). Volitelně `<noscript>` iframe. Cookies hlásí jen svou (GTM sám cookies nezapisuje), cookies značek uvnitř se neřeší.
4. `google_analytics`: gtag.js s `config` na ID, kategorie statistics, cookies `_ga`, `_ga_*`.
5. Když je na webu vyplněné ID GTM i přímého Analytics, nic nevypínej. Jen jednou za request zapiš varování do logu (dvojí počítání zobrazení). README to popíše (úkol 013).

## Nedělat
- Nesahat na aplikaci it-elektro ani jinou aplikaci. Pracuje se jen v repozitáři balíčku.
- Žádná reálná ID, domény, názvy firem, texty ani služby konkrétního webu v kódu, testech, README ani ukázkovém configu. Hosty jen `example.test` (a `*.example.test`), ID z `env()`, v testech smyšlené hodnoty (`GTM-TEST123`, `G-TEST123`).
- Nestavět Meta Conversions API, Marketing API, Business Extension, Sklik API ani odesílání e-mailu, telefonu nebo adresy.
- Necommitovat, dokud o to Petr neřekne.

## Hotovo když
- Testy: prázdné ID = služba vypnutá; GTM se vloží po souhlasu se statistics i jen s marketingem; GA jen se statistics; extend() vlastní služby; neznámá služba = výjimka; varování při GTM + GA; cookies služeb jsou v JSON configu pro JS.
- Pest test podle „Hotovo když“, celá sada `vendor/bin/pest` projde.
- `vendor/bin/pint --dirty --format agent`.

## Po dokončení
Stav v `.ai/tasks/README.md`, shrnutí: co se změnilo, co jsi rozhodl sám, co chybí. Necommitovat.

## Shrnutí
Služby mají společné rozhraní. `extend()` přidá vlastní. Prázdné ID službu vypne, neznámý klíč vyhodí výjimku. GTM se načte po kterékoli volitelné kategorii, nebo hned při `load: immediate`. Analytics jen po statistice. GTM a Analytics dohromady jednou za request zalogují varování. Necommitováno.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** hotovo
- **Co je hotové:** Společný základ služeb a vlastní služby přes extend(). Dvě služby Googlu: Tag Manager a přímé Analytics.
- **Odchylky:** nesoulad — stav v README je hotovo, commit `^008:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
