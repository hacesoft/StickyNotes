[🇨🇿 **Česky**](MOBILNI_LAYOUT.md) | [🇬🇧 English](../en/MOBILE_LAYOUT.md)

# Lístečky: mobilní rozložení

Aktuální chování: 2.0.33 (desktopový panel upraven od 2.0.21). Aplikace používá Layout API Shared App Core na Nextcloudu 35.

Od verze **2.0.33** je na telefonu či tabletu nástěnka jednou vlastní svisle posuvnou oblastí: tažením prstem nahoru nebo dolů přes **plochu lístečku** se dostanete ke všem dalším lístečkům. Nemusí být zapnuté Ruční řazení a není potřeba používat úchop ⠿. Výsuvné menu se posouvá nezávisle. Předchozí 2.0.32 opravovala pouze přeskládání pořadí.

Nástěnka využívá rozložení Core. Na telefonu se filtry kategorií, stavů, řazení a hledání otevřou tlačítkem **Filtry**. Po výběru kategorie nebo stavu se nabídka zavře a hlavní část obrazovky zůstává pro lístečky. Editor a nastavení se posouvají uvnitř dialogu, který reaguje na otevřenou klávesnici.

## Kontrola na telefonu

Otevřete více než pět lístečků a **tahem prstu po jejich ploše** přejeďte od prvního až k poslednímu a zpět. Zkontrolujte také posun po titulku, obsahu a mezerách mezi lístečky, při otevřeném i zavřeném menu, v portrétu i na šířku. Potom otevřete dlouhý lísteček i nastavení. Ve formuláři otevřete klávesnici a ověřte dosažitelnost tlačítka Uložit.

## Stromy kategorií a filtrů (2.0.19)

Ve výsuvné nabídce jsou samostatné rozbalovací skupiny **Kategorie** a **Filtry**. Ve Filtrech zůstává výběr počtu lístečků na stránku, hledání a řazení. Tlačítko Nový lísteček respektuje šířku panelu a nezpůsobuje vodorovný posuvník. Na počítači je stejný obsah v levém svisle posuvném sloupci. Ouškem lze sloupec zasunout nebo vysunout; stav se ukládá pro každý účet Nextcloudu (`sidebar_expanded`).

## Přesouvání lístečků prstem (2.0.32)

V **Nastavení aplikace → Rozložení** vyberte **Ruční řazení**. Na telefonu nebo tabletu s dotykovým ovládáním se pak v pravé části titulku každého lístečku zobrazí úchopové tlačítko **⠿**. Přidržte na něm prst, přetáhněte lísteček nad jiný lísteček stejné skupiny a uvolněte. Nové pořadí se uloží stejným způsobem jako při přesouvání myší na desktopu.

**Připnuté** lístečky lze přesouvat jen mezi připnutými, nepřipnuté pouze mezi nepřipnutými. Přesun ke spodnímu či hornímu okraji posuvné oblasti pomáhá dojít k vzdálenějším lístečkům. Tažení mimo úchopové tlačítko zůstává standardním posouváním stránky a akcemi na lístečku. V ostatních režimech řazení se úchop nezobrazuje. Úprava se týká pořadí na nástěnce, nikoli libovolného umístění lístečku v souřadnicích obrazovky.
