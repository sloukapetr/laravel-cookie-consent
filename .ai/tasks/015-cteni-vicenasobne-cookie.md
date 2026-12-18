# 015 – Čtení souhlasu, když prohlížeč pošle stejnou cookie víckrát

Stav: hotovo | Opravuje B001 | Verze 2.0.8

## Cíl
Uložená volba se přečte i tehdy, když prohlížeč pošle dvě cookies stejného jména a PHP z nich v `$_COOKIE` nechá tu, která nejde rozšifrovat.

## Příčina
Cookie se ukládá jen pro aktuální host (bez `Domain`). Starší kopie na `Domain` hostu nebo na nadřazené doméně (`.example.test`) zůstane. Prohlížeč pošle obě. PHP si nechá jednu a `current()` při chybě dešifrování vrátí null. Fronta Laravelu navíc udrží jen jednu cookie na jméno a cestu, takže `Cookie::forget` na druhou doménu tu první přepíše.

## Kroky
1. `current()` zkusí každou hodnotu z hlavičky `Cookie` a vezme nejnovější, která se rozšifruje a patří k verzi webu.
2. Při uložení se kopie na ostatních doménách smažou hlavičkami `Set-Cookie` přidanými přímo na odpověď, ne přes frontu.
3. Stejně se mažou staré cookies (`legacy_cookies`) a cookies odvolaných služeb, na všech doménách.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** hotovo
- **Co je hotové:** Uložená volba se přečte i tehdy, když prohlížeč pošle dvě cookies stejného jména a PHP z nich v $_COOKIE nechá tu, která nejde rozšifrovat. Commity: 015: Čtení souhlasu, když prohlížeč pošle stejnou cookie víckrát (B001).
- **Odchylky:** neznámé (doplněno zpětně)
- **Commit:** 4c857af 015: Čtení souhlasu, když prohlížeč pošle stejnou cookie víckrát (B001)
