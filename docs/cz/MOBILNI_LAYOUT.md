[🇨🇿 **Česky**](MOBILNI_LAYOUT.md) | [🇬🇧 English](../en/MOBILE_LAYOUT.md)

# Lístečky: mobilní rozložení

Aktuální chování: 2.0.26 (desktopový panel upraven od 2.0.21). Aplikace používá Layout API Shared App Core na Nextcloudu 35.

Nástěnka má jednu hlavní posuvnou oblast Core. Na telefonu se filtry kategorií, stavů, řazení a hledání otevřou tlačítkem **Filtry**. Po výběru kategorie nebo stavu se nabídka zavře a hlavní část obrazovky zůstává pro lístečky. Editor a nastavení se posouvají uvnitř dialogu, který reaguje na otevřenou klávesnici.

## Kontrola na telefonu

Přibližte nástěnku, posuňte ji do stran a otevřete dlouhý lísteček i nastavení. Ve formuláři otevřete klávesnici a ověřte dosažitelnost tlačítka Uložit.

## Stromy kategorií a filtrů (2.0.19)

Ve výsuvné nabídce jsou samostatné rozbalovací skupiny **Kategorie** a **Filtry**. Ve Filtrech zůstává výběr počtu lístečků na stránku, hledání a řazení. Tlačítko Nový lísteček respektuje šířku panelu a nezpůsobuje vodorovný posuvník. Na počítači je stejný obsah v levém svisle posuvném sloupci. Ouškem lze sloupec zasunout nebo vysunout; stav se ukládá pro každý účet Nextcloudu (`sidebar_expanded`).
