# Hacesoft Sticky Notes – Žluté lístečky pro Nextcloud

**Česky** · [English](README.md)

**Žluté lístečky (Sticky Notes)** umožňují vytvářet barevné poznámky a jednoduché úkoly přímo v Nextcloudu. Poznámky můžete třídit do kategorií, sdílet s uživateli nebo skupinami, přiřazovat jako úkoly a zobrazovat na nástěnce Nextcloudu.

**Přístup a viditelnost:** správce v předposlední záložce Nastavení řídí viditelnost Widgetu, Rozložení a Oznámení (samostatně Nextcloud/ntfy). Přepínač Omezit O aplikaci na správce zapisuje pouze `hc_stickynotes/core_about_visibility`; Core 0.20.9 zajišťuje plné a omezené zobrazení. Osobní preference ani oznámení se tím nemažou. Podrobnosti: [Nastavení](docs/cz/SETTINGS_CZ.md).

## Co aplikace umí

- **Poznámky a úkoly:** editor formátovaného textu, priority, termíny, připnutí a dokončování úkolů.
- **Kategorie a vzhled:** vlastní a systémové kategorie, barvy a vzhled lístečků.
- **Sdílení a přiřazování:** přístup uživatelů a skupin Nextcloudu, dostupná práva pro čtení a úpravy.
- **Připomínky:** nastavitelná oznámení Nextcloudu a volitelné zprávy přes ntfy.
- **Nástěnka:** lístečky přímo na Nextcloud Dashboardu; počet řádků a sloupců widgetu nastavuje pouze správce, ostatní předvolby má každý uživatel vlastní.
- **Pohodlné ovládání:** hledání, filtry, řazení, vlastní pořadí a responzivní rozhraní.
- **Jazyky:** 11 jazyků rozhraní, náhradním jazykem je angličtina.

## Ochrana sdílených úprav (2.0.34)

Při současné editaci sdíleného lístečku server ověřuje revizi. Starý editor nemůže přepsat novější změny a rozepsaný obsah při konfliktu zůstává zachován. [Podrobnosti](docs/cz/SOUBEZNE_UPRAVY_CZ.md).

## Rozložení aplikace

Hlavička zobrazuje schválenou ikonu, název a **skutečně nainstalovanou verzi**. Tlačítko **Nový lísteček** je na začátku levého panelu. Kategorie jsou v rozbalovací části **Kategorie**; kliknutím na její záhlaví lze celý seznam sbalit a znovu rozbalit. Výběr „Všechny kategorie“ neomezuje poznámky podle kategorie. Samotné filtrování zůstává samostatné a stránkování respektuje osobní předvolbu.

Na počítači se levý panel otevírá a zavírá bočním ouškem; v otevřeném stavu je svisle posouvatelný a jeho stav se pamatuje pro každý účet Nextcloudu. Na dotykovém telefonu/tabletu se otevírá jako výsuvná karta. Změny rozložení nemažou ani neupravují uložené lístečky, jejich sdílení a nastavení.

## Snímky obrazovky

Snímky obrazovky jsou dostupné samostatně na GitHubu; **nejsou přibalené do instalace ani do vývojového projektového ZIPu**.

![Přehled Žlutých lístečků](https://raw.githubusercontent.com/hacesoft/nextcloud-stickynotes/main/screenshot/01_1.png)

![Mobilní rozhraní](https://raw.githubusercontent.com/hacesoft/nextcloud-stickynotes/main/screenshot/02.png)

![Editor lístečku a úkolu](https://raw.githubusercontent.com/hacesoft/nextcloud-stickynotes/main/screenshot/03.png)

## Jak začít

Oficiální podepsané vydání instalujte prostřednictvím [katalogu aplikací Nextcloud](https://apps.nextcloud.com/apps/hc_stickynotes) ve správě **Nextcloud → Aplikace**. Požadavky: **Nextcloud 35**, **PHP 8.3+** a samostatně nainstalovaný **[Hacesoft Shared App Core](https://github.com/hacesoft/core) 0.20.9+**.

Na GitHubu jsou zdrojové kódy. Skript `sudo sh install.sh` slouží **výhradně vývojářům a správcům odpovídajícího Docker nasazení**, nikoli běžným uživatelům. Viz [návod k instalaci](docs/cz/INSTALL_CZ.md).

## Podrobná dokumentace

- [Základy práce s lístečky](docs/cz/USER_GUIDE_CZ.md) · [Editor](docs/cz/EDITOR_CZ.md)
- [Kategorie a vzhled](docs/cz/CATEGORIES_CZ.md) · [Sdílení a přiřazování](docs/cz/SHARING_CZ.md)
- [Widget nástěnky](docs/cz/DASHBOARD_CZ.md) · [Nastavení](docs/cz/SETTINGS_CZ.md) · [Globální vyhledávání](docs/cz/VYHLEDAVANI_CZ.md)
- [Oznámení a připomínky](docs/cz/NOTIFICATIONS_CZ.md) · [Mobilní rozhraní](docs/cz/MOBILNI_LAYOUT.md)
- [Instalace](docs/cz/INSTALL_CZ.md) · [Aktualizace](docs/cz/UPDATE_CZ.md)
- [Veškerá dokumentace](docs/cz/README_CZ.md) · [Dokumentace pro vývojáře](docs/cz/DEVELOPMENT_CZ.md)

**Správa CSS/JS se stálými názvy:** [Správa frontendových souborů a odstranění starých verzí](docs/cz/SPRAVA_FRONTEND_ASSETU_CZ.md).

## Projekt

[Nextcloud App Store](https://apps.nextcloud.com/apps/hc_stickynotes) · [Historie změn](CHANGELOG.cs.md) · [Nahlásit chybu](https://github.com/hacesoft/StickyNotes/issues) · [Licence (AGPL-3.0-or-later)](LICENSE)

## Aktuální chování (2.0.44)

Širší lístečky zachovávají všechny ikony v jediném řádku bez posuvníku. Průhledné je jen pozadí panelu. Ikony zůstávají plně viditelné také u dokončených lístečků. Na cizím lístečku klepněte na vlastníka pro zobrazení oprávnění. Do koše může lísteček přesunout pouze vlastník, a to i po dokončení. Přiřazení nezmění vlastníka.

Tlačítko Nový lísteček je první položkou panelu. Pod filtry je samostatná sekce **Nástroje** pro hromadné přesuny, import a export JSON. Export nabízí pouze vlastní lístečky aktuálního pohledu mimo koš. Samotné sdílení ani přiřazení právo exportu nedává. Import vytváří soukromé kopie v účtu přihlášeného uživatele.

Opravena chyba HTTP 500 při přesunech, změnách obsahu a formátování. Nová revize se předává jako číslo při kontrole původní revize. Databázové schéma se nemění.

Křížek × uloží změny všech karet nastavení. Kliknutí mimo okno ani Escape je nezavře. Změny jednotlivých částí se zapisují postupně. Při chybě zůstanou rozepsané hodnoty v okně a již uložené změny zůstávají platné. Zapnutí automatického mazání nadále vyžaduje potvrzení správce.

**Všechny aktivní** zahrnují vlastní, sdílené a přiřazené nedokončené lístečky. Osobní volbu **Zobrazovat počty lístečků v nabídce** najdete v Rozložení aplikace. Výchozí stav je vypnuto. Kategorie ukazují počty pro zvolený filtr, filtry pro zvolenou kategorii. Všechny aktivní ruší výběr kategorie. Počty se vztahují na všechny stránky před textovým hledáním.

**Kopie a šablony.** Na vlastní kartě otevřete ⧉ a zvolte **Duplikovat** nebo **Uložit jako šablonu**. Duplikát se otevře v editoru a vznikne až po uložení. Ve filtrech otevřete **Šablony** a použijte ＋. Návrh zachová obsah, formátování, barvu, dostupnou kategorii, typ a prioritu. Začíná bez termínu, opakování, dokončení, příjemců, historie a sdílení. Šablona je soukromá. Z koše se vrací mezi šablony.

**Opakované úkoly.** V poli **Typ** zvolte denní, týdenní, měsíční nebo roční úkol a nastavte termín. Po kliknutí na 🔁 zůstane tentýž úkol aktivní a termín se posune na nejbližší další výskyt v budoucnosti. Zmeškané výskyty se přeskočí. Nevzniká samostatný záznam každého splnění. Pravidlo používá místní čas a časové pásmo prohlížeče při nastavení termínu. V kratším měsíci se použije poslední dostupný den, pak se vrátí původní den. Pro ukončení opakování změňte typ na běžný úkol.

**Hromadné operace.** V nabídce Nástroje → Hromadné operace vyberte 1 až 100 vlastních položek napříč stránkami aktuálního pohledu. Podle složky je můžete archivovat, přemístit do koše, nebo obnovit. Při konfliktu jediné revize se neprovede žádný přesun.

**Přenos JSON.** V nabídce Nástroje zvolte **Exportovat JSON**. Soubor obsahuje čitelný text a formátování, uchovávejte ho v soukromí. Volba **Importovat JSON** přijímá formát `hc_stickynotes/1` do 5 MiB a 100 položek. Import vytvoří nové soukromé kopie. Opakovaný import vytvoří další kopie. Přenáší se také priorita, termín, opakování, dokončení, archiv a šablony. Kategorie se přiřadí jen při jednoznačné shodě názvu. Koš, účty, sdílení, přiřazení a historie se nepřenášejí. Neplatná dávka se odmítne celá.

**Historie verzí 🕘** je na vlastních běžných i dokončených lístečcích. Vyberte předchozí verzi podle čísla, času změny a účtu, který změnu provedl. Náhled zobrazí prostý text. Po potvrzení se obnoví název, obsah i formátování. Příjemci uvidí obnovený obsah podle aktuálních práv. Sdílení, kategorie, termín a dokončení se nemění. Stav před obnovou lze obnovit stejným postupem.

Každý lísteček má nejvýše 20 předchozích verzí obsahu od první úpravy po aktualizaci. Změny samotného stavu, přesuny a ukládání beze změny obsahu nevytvářejí snímek. Starší revize proto nemusí mít souvislá čísla. Pro přístup k historii položku nejprve vraťte z koše nebo archivu.

**Nastavení → Přístup a viditelnost → Koš.** Automatické mazání je vypnuté. Správce může pro všechny účty potvrdit 30, 60 nebo 90 dní. Lhůta běží od pozdějšího z okamžiků přesunu do koše a zapnutí nebo změny lhůty. Hodinová úloha Nextcloudu trvale odstraní nejvýše 50 prošlých položek za běh včetně jejich historie, formátování, sdílení a přiřazení. Vypnutí zastaví další plánovaný úklid. Vyprázdněné položky lze získat jen ze zálohy.

**Archiv a koš.** Vlastník může přesunout lísteček do archivu (📦) nebo koše (🗑). Obě složky najde ve filtrech. Karty v nich jsou pouze pro čtení s prostým náhledem. Přesun skryje lísteček všem příjemcům, z Dashboardu, globálního hledání a z dalších připomínek. Vyhledávací pole ve složce funguje dál.

Šipka ↩ obnoví původní umístění. Z koše se archivovaný lísteček vrátí do archivu. Po návratu mezi běžné lístečky se obnoví přístup podle zachovaných sdílení a přiřazení, formátování i termínu. Dokončený úkol hledejte v části **Hotovo**. Ve výchozím nastavení se koš automaticky nevyprazdňuje. Lístečky odstraněné před aktualizací nelze touto funkcí obnovit.

Levý panel lze na počítači zasouvat; na dotykových zařízeních funguje jako výsuvná nabídka. Správcovská karta **Přístup a viditelnost** nastavuje dostupnost karet a nezávislé omezení About pouze pro Sticky Notes (`core_about_visibility`); plnou nebo omezenou kartu vykresluje Core 0.20.9+ v Nastavení aplikace.

CSS a JavaScript používají stálé názvy (`style.css`, `app.js`, `dashboard.js`, `hc-core-guard.js`). Databázové schéma vytvářejí nativní migrace Nextcloudu. Na mobilu se nástěnka svisle posouvá tažením po ploše lístečku; úchop **⠿** slouží pouze ke změně pořadí při ručním řazení. Historie změn je v [changelogu](CHANGELOG.cs.md).

Lišta začíná úpravou, sdílením a připnutím. Archiv a koš jsou na konci. Editor ukazuje datum a čas vytvoření lístečku.
