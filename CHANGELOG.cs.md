# Historie změn

## 2.0.44 — 2026-12-18

Lišta začíná úpravou, sdílením a připnutím. Archiv a koš jsou na konci. Editor ukazuje datum a čas vytvoření lístečku.

## 2.0.43 — 2026-12-18

Širší lístečky zachovávají všechny ikony v jediném řádku bez posuvníku. Průhledné je jen pozadí panelu. Ikony zůstávají plně viditelné také u dokončených lístečků.

## 2.0.42 — 2026-12-18

Nástroje jsou v jednom poloprůhledném pruhu u spodního okraje karty. V úzkém prostoru posuňte pruh vodorovně. Na cizím lístečku klepněte na vlastníka pro zobrazení oprávnění. Do koše může lísteček přesunout pouze vlastník, a to i po dokončení. Přiřazení nezmění vlastníka.

## 2.0.41 — 2026-12-17

Tlačítko Nový lísteček je první položkou panelu. Pod filtry je samostatná sekce **Nástroje** pro hromadné přesuny, import a export JSON. Export nabízí pouze vlastní lístečky aktuálního pohledu mimo koš. Samotné sdílení ani přiřazení právo exportu nedává. Import vytváří soukromé kopie v účtu přihlášeného uživatele.

## 2.0.40 — 2026-12-17

Opravena chyba HTTP 500 při přesunech, změnách obsahu a formátování. Nová revize se předává jako číslo při kontrole původní revize. Databázové schéma se nemění.

Křížek × uloží změny všech karet nastavení. Kliknutí mimo okno ani Escape je nezavře. Změny jednotlivých částí se zapisují postupně. Při chybě zůstanou rozepsané hodnoty v okně a již uložené změny zůstávají platné. Zapnutí automatického mazání nadále vyžaduje potvrzení správce.

**Všechny aktivní** zahrnují vlastní, sdílené a přiřazené nedokončené lístečky. Osobní volbu **Zobrazovat počty lístečků v nabídce** najdete v Rozložení aplikace. Výchozí stav je vypnuto. Kategorie ukazují počty pro zvolený filtr, filtry pro zvolenou kategorii. Všechny aktivní ruší výběr kategorie. Počty se vztahují na všechny stránky před textovým hledáním.

## 2.0.39 — 2026-12-16

Oprava kroku 15/19 na Nextcloudu 35. Původní migrace 2000Date20261216140000 používá pro povinný sloupec `repeat_rule` výchozí hodnotu `none`. Původní úkoly zůstávají bez opakování. Po neúspěšné instalaci 2.0.38 použijte celý nový balíček bez odinstalace a ručních změn databáze.

## 2.0.38 — 2026-12-16

Přidány soukromé kopie a šablony, čtyři kalendářní intervaly, dávkové přesuny s kontrolou revizí a přenos JSON. Opraven posun termínu při otevření editoru. Nativní migrace přidává `repeat_rule`.

## 2.0.37 — 2026-12-16

**Historie verzí 🕘** je na vlastních běžných i dokončených lístečcích. Vyberte předchozí verzi podle čísla, času změny a účtu, který změnu provedl. Náhled zobrazí prostý text. Po potvrzení se obnoví název, obsah i formátování. Příjemci uvidí obnovený obsah podle aktuálních práv. Sdílení, kategorie, termín a dokončení se nemění. Stav před obnovou lze obnovit stejným postupem.

Každý lísteček má nejvýše 20 předchozích verzí obsahu od první úpravy po aktualizaci. Změny samotného stavu, přesuny a ukládání beze změny obsahu nevytvářejí snímek. Starší revize proto nemusí mít souvislá čísla. Pro přístup k historii položku nejprve vraťte z koše nebo archivu.

**Nastavení → Přístup a viditelnost → Koš.** Automatické mazání je vypnuté. Správce může pro všechny účty potvrdit 30, 60 nebo 90 dní. Lhůta běží od pozdějšího z okamžiků přesunu do koše a zapnutí nebo změny lhůty. Hodinová úloha Nextcloudu trvale odstraní nejvýše 50 prošlých položek za běh včetně jejich historie, formátování, sdílení a přiřazení. Vypnutí zastaví další plánovaný úklid. Vyprázdněné položky lze získat jen ze zálohy.

## 2.0.36 — 2026-12-16

**Archiv a koš.** Vlastník může přesunout lísteček do archivu (📦) nebo koše (🗑). Obě složky najde ve filtrech. Karty v nich jsou pouze pro čtení s prostým náhledem. Přesun skryje lísteček všem příjemcům, z Dashboardu, globálního hledání a z dalších připomínek. Vyhledávací pole ve složce funguje dál.

Šipka ↩ obnoví původní umístění. Z koše se archivovaný lísteček vrátí do archivu. Po návratu mezi běžné lístečky se obnoví přístup podle zachovaných sdílení a přiřazení, formátování i termínu. Dokončený úkol hledejte v části **Hotovo**. Koš se automaticky nevyprazdňuje. Lístečky odstraněné před aktualizací nelze touto funkcí obnovit.

## 2.0.35 — 2026-12-16

- Integrované globální vyhledávání Nextcloudu 35: registrovaný `NoteSearchProvider`, titulky a prostý obsah poznámek, stránkování a odkazy přímo do konkrétního lístečku.
- SQL hledání uplatňuje ACL vlastníka, přímého i skupinového přiřazení a sdílení. Ověření probíhá serverově pro přihlášeného uživatele; žádné dotazy se neposílají třetím stranám.
- Zachován stávající odkaz `?note=ID`, mobilní scrollování, revize 2.0.34, nativní migrace, soukromá konfigurace a stálé CSS/JS soubory.
- Přidán izolovaný regresní skript a CZ/EN návody. Není nutná nová DB migrace ani nové překladové klíče.

## 2.0.34 — 2026-12-16

- První etapa rozšíření inspirovaná Quick notes: bezpečná ochrana proti souběžnému přepsání sdílených lístečků (monotónní `revision`, atomické CAS, HTTP 409). Upozornění uchovává rozepsaný text v otevřeném editoru.
- Text a HTML formátování se ukládají v jedné serverové operaci; samostatný starší editor endpoint také vyžaduje revizi. Dokončení a smazání lístečku kontroluje revizi. Dosavadní vlastníci, sdílení a upozornění zůstávají zachováni.
- Přidána výhradně aditivní nativní migrace sloupce `revision` s výchozí hodnotou 1. Žádné mazání dat ani úprava dříve aplikované migrace.
- Screenshot 01.png nahrazen veřejným odkazem na 01_1.png (bez obrázku v archivu), 02.png a 03.png beze změny.
- Lokalizace tří nových hlášení v 11 jazycích, nové návody CZ/EN. CSS/JS ponechány se stálými názvy.

## 2.0.33 — 2026-12-06

- Opraven skutečný problém mobilu: **svislé posouvání celé nástěnky**. Předchozí verze 2.0.32 řešila změnu pořadí lístečků, nikoli nemožnost listovat dolů k dalším lístečkům.
- V dotykovém režimu je nyní posuvnou oblastí hlavní nástěnka; opraven řetězec omezení výšky Core → pracovní plocha → obsah → nástěnka (`min-height:0`, `overflow-y:auto`, `touch-action:pan-y`). Výsuvný panel kategorií a filtrů zůstává samostatný.
- Dotykem na libovolné místo lístečku mimo úchop ⠿ lze posouvat nahoru a dolů; úchop je nadále vyhrazen pouze pro ruční změnu pořadí. Desktop se nemění.
- Beze změn databáze, lístečků, oprávnění, Core a 11 překladových katalogů. CSS/JS ponechávají stálé názvy.

## 2.0.32 — 2026-12-05

- Opraveno ruční přeskupování lístečků na dotykových telefonech a tabletech: nativní HTML drag-and-drop je doplněn o dotykové ovládání přes úchopové tlačítko ⠿ v pravé části titulku každého lístečku. Úchop je viditelný jen v režimu Ruční řazení na dotykovém rozložení.
- Přesun používá stejnou uloženou konfiguraci `noteOrder` a API `/api/layout` jako desktop. Respektuje připnuté/nepřipnuté skupiny, podporuje posun nástěnky u okraje během tahu a při chybě zápisu obnoví předchozí pořadí.
- Běžné svislé posouvání dotykem mimo úchop, tlačítka lístečků, sdílení, obsah a desktopový drag-and-drop zůstávají zachovány. Databáze, oprávnění, Core ani migrace se nemění.
- Názvy CSS/JS zůstávají bez verze (`style.css`, `app.js`, `dashboard.js`, `hc-core-guard.js`); nový popisek úchopu je přeložen ve všech 11 jazycích.


## 2.0.31 — 2026-12-03

- Zaveden trvalý standard HaCeSOFT: názvy `style.css`, `app.js`, `dashboard.js` a `hc-core-guard.js` se s dalšími verzemi nemění. Opraveny všechny odkazy z PHP šablon, controlleru, Dashboard widgetu, instalátoru i vydávacích skriptů.
- CSS, Dashboard a Core Guard se načítají standardně přes Nextcloud; dynamické `app.js` zůstává načítáno s parametrem `?v=<nainstalovaná verze aplikace>`. Verze patří do `info.xml`, dokumentace a vydávacích archivů, nikoli do jmen CSS/JS.
- Instalační a vydávací skripty bezpečně archivují **pouze rozpoznané historické CSS/JS soubory s verzí v názvu** mimo `src/`; před přesunem ověří stálé soubory a aktivní PHP odkazy. Neznámé soubory nebo symbolické odkazy zablokují pokračování. Zdrojový ZIP, instalační ZIP i TAR.GZ obsahují právě čtyři soubory se stálými názvy.
- Nemění se databázové migrace, uložené lístečky, kategorie, sdílení, nastavení Core ani všech 11 překladů. Původní ikona SVG je zachována; screenshoty zůstávají externí.
- Dokumentace CZ/EN popisuje jednorázový přechod a nutnost zahrnout odstranění starých verzovaných souborů do Git commitu.


## 2.0.30 — 2026-12-02

- Opraven vývojářský instalátor: při nálezu starých verzovaných CSS/JS v existujícím checkoutu se již nezastaví v kroku 05/19. Před kopírováním provede bezpečnou dvoufázovou kontrolu a přesune pouze rozpoznané historické soubory do `.hc-asset-archives/` mimo `src/`, bez jejich smazání.
- Stejný postup funguje i v `build-release.sh`; ověření `src/`, izolované instalační kopie i finálních ZIP/TAR.GZ zůstává blokující. Neznámé soubory a symbolické odkazy nejsou automaticky přesouvány.
- Doplněny záložní cesty do `.gitignore`, vývojářské návody a bezpečné chování přepínače `--prune`. Všechny čtyři aktuální assety používají verzi 2.0.30. Databáze, lístečky, sdílení a Core beze změny.

## 2.0.29 — 2026-12-02

- Doplněna blokující kontrola verzovaných CSS/JS souborů: ve zdrojích, GitHub ZIPu, runtime ZIPu a TAR.GZ je povolen právě jeden aktuální CSS a tři aktuální JS soubory. Vývojářský instalátor ověřuje také cílovou instalaci; uživatelská data zůstávají nedotčena.
- Doplněn cílený nástroj pro odstranění starých verzovaných CSS/JS souborů ve vývojovém Git checkoutu a český/anglický návod, jak přenést i jejich odstranění do GitHubu (`git add -A`).

- Migrace čtyř tabulek nyní používá výslovné názvy u `hasTable()` / `getTable()` / `createTable()` i přímé deklarace sloupců a indexů podle osvědčeného vzoru FamilyTree. Statická kontrola Publisheru CP21 tak nemusí odvozovat názvy tabulek z proměnných.
- Zachovány přesně stejné čtyři tabulky, 32 sloupců, 7 indexů, typy, výchozí hodnoty a bezpečnostní pravidla jako ve 2.0.28. Žádné mazání lístečků, kategorií, sdílení ani reset historie migrací. Opravné kroky a vývojářský instalátor zůstávají beze změny.
- Zvýšena verze a názvy verzovaných souborů na 2.0.29; žádné funkční změny rozhraní.

## 2.0.28 — 2026-12-02

- Opraven pád vývojářského `install.sh` na Nextcloudu 35.0.3, který nemá příkaz `occ migrations:migrate`. Nativní migrace a repair kroky spouští Nextcloud při `app:enable` a v případě potřeby se použije pouze cílené API aktualizace aplikace.
- Doplněna nezávislá **kontrola pouze pro čtení** všech čtyř tabulek, požadovaných sloupců, primárních klíčů a indexů. Existující lístečky, sdílení, kategorie i historie migrace 2.0.27 zůstávají beze změny.
- Zachována obnova původního kódu při selhání. Dokumentace vysvětluje, že nativní migrace databáze mohou zůstat provedené i po vrácení kódu.

## 2.0.27

- Opravena první instalace databáze z Nextcloud App Storu/OCC: nativní, nedestruktivní migrace pro všechny čtyři tabulky.
- Doplněna kontrola schématu po instalaci/aktualizaci, bezpečné doplnění indexů a volitelných sloupců.
- Vývojářský instalátor používá historii migrací OCC. Existující lístečky, sdílení a kategorie se nemažou.
- Podpora databázových kontrol CP21 Publisheru 0.3.41; neúplná dříve používaná databáze zůstává blokovaná.

## 2.0.26 — 2026-12-02

- Odstraněn nadbytečný podtitulek „Dvojklikem na nadpis obnovíte polohu okna“ z hlavičky Nastavení aplikace. Zachována možnost přesouvání okna a jeho dosavadní ovládání.
- Odstraněny nepoužívané CSS styly podtitulku a překladový klíč ze všech 11 jazykových katalogů. Žádné změny lístečků, databáze, sdílení, notifikací nebo Core.
- Verze aplikace a názvy načítaných frontendových souborů aktualizovány na 2.0.26.

## 2.0.25 — 2026-12-02

- Doplněn překlad nápovědy pro obnovení polohy okna dvojklikem ve všech 11 jazycích a odstraněny nepoužívané překlady kontroly aktualizací a porovnávání verzí s GitHubem.
- Lokalizována uživatelská hlášení při spuštění, chybách rozhraní a známých chybách API (oprávnění, validace a ntfy). Stabilní interní identifikátory chyb a HTTP stavy zůstávají stejné; nepředvídané chyby zobrazí bezpečnou lokalizovanou zprávu a diagnostika zůstane v konzoli.
- Dokumentace nově popisuje zasouvací desktopový panel a osobní ukládání jeho stavu. Historické zmínky o globálním About jsou upřesněny; aktuálně platí nastavení pro jednotlivé aplikace přes Core 0.20.9+.
- Aktualizovány verzované soubory a vydávací metadata. Bez změn databáze, obsahu lístečků, oprávnění, oznámení, editoru nebo Core.

## 2.0.24 — 2026-12-02

- Nová předposlední záložka **Přístup a viditelnost**, přístupná výhradně správcům; checkboxy Widget, Rozložení, Oznámení (a zvlášť Nextcloud a ntfy) a omezení About pouze pro Sticky Notes (Core 0.20.9+).
- Nastavení viditelnosti karet je globální jen pro Sticky Notes a ukládá se serverem; běžný uživatel nemůže měnit globální konfiguraci ani API. Viditelná karta Widget je pro něj pouze ke čtení.
- Omezení About se ukládá přes administrátorské API Sticky Notes pod klíčem `hc_stickynotes/core_about_visibility`. Core 0.20.9 jej načítá pro tuto aplikaci; ostatní aplikace ani technická oprávnění se nemění.
- Skrytí karty nemění uživatelská data, tokeny, notifikační preference ani samotné doručování upozornění. Bez databázových migrací a bez změn editoru.

## 2.0.23 — 2026-12-01

- Desktopová hlavička má statistiky (Celkem / Aktivní / Dokončené) na stejném řádku jako název aplikace, zarovnané doprava; číslo verze zůstává pod názvem. Na menší šířky a dotykový mobil/tablet se zatím nesahá. Počty a jejich výpočet zůstávají beze změny.


## 2.0.22 — 2026-12-01

- Odstraněna duplicitní položka „O aplikaci“ z levého menu. Jediný vstup zůstává přes **Nastavení aplikace → O aplikaci**, kde plný i omezený obsah vykresluje přímo HC Shared App Core.
- Opraveno příliš velké logo HC Shared App Core v About: odstraněno plošné CSS `height:auto` zasahující do grafiky sdílených komponent; pouze uvnitř About je navíc omezen maximální rozměr ikon.
- Beze změn uložených lístečků, databáze, ntfy a sdílení. Omezení About je od 2.0.24 samostatné pro každou aplikaci.


## 2.0.21 — 2026-12-01

- Sjednoceno About se záložkou nastavení podle FamilyTree: plný i omezený obsah vytváří výhradně Shared App Core včetně vydavatele a testování.
- Doplněno desktopové ouško a zasouvací levý panel; stav se ukládá samostatně pro každý účet Nextcloudu.
- Opraveno tlačítko Nový lísteček: běžné responzivní tlačítko bez ořezu textu.
- Výsuvný panel mobilu/tabletu, data, oprávnění, ntfy i nastavení Dashboardu beze změny.

## 2.0.20 — 2026-12-01

- Historický stav 2.0.20: Opraveno zobrazení About při tehdejší globální politice Core „Pouze správci“ (od 2.0.24 ji nahradila politika pro konkrétní aplikaci): položka nyní zůstává dostupná běžným uživatelům a otevírá omezenou kartu se sdělením o uzamčení, bez přístupu k administrátorským informacím. Plné About dál poskytuje Core pouze autorizovaným uživatelům.
- Doplněny překlady dvou nových hlášení do všech 11 jazyků. Změny nezasahují do dat, sdílení, notifikací ani databázového schématu.


## 2.0.19 — 2026-12-01

- Stávající tlačítka stavových filtrů (Vše, Moje lístečky, Přiřazené mně, Sdílené a Hotovo) přesunuta do samostatného rozbalovacího stromu **Filtry** vedle stromu **Kategorie**. Uvnitř zůstává také hledání, řazení a osobní stránkování. Význam filtrů ani viditelnost lístečků se nemění.
- Opravena šířka tlačítka **Nový lísteček** v levém panelu na počítači i ve výsuvné nabídce na dotykových zařízeních; odstraněno zbytečné vodorovné posouvání.
- Zachován pevný svisle posouvatelný panel na počítači a výsuvná nabídka na mobilu/tabletu. Aktualizována dokumentace a verze frontendových souborů na 2.0.19. Bez změny databáze nebo obsahu lístečků.

## 2.0.18 — 2026-12-01

- Zvýšena verze na 2.0.18 pro aktualizaci prostřednictvím Nextcloud App Storu / OCC. Sjednocena verze v `info.xml`, názvech JS/CSS, odkazech v šablonách a controlleru, sestavovacích kontrolách a aktuální dokumentaci.
- Obsahuje hlavičku podle FamilyTree (ikona, název, skutečně instalovaná verze), tlačítko Nový lísteček v levém panelu a rozbalovací skupinu kategorií připravené v předchozí testovací verzi 2.0.17. Bez změny datového modelu, migrace lístečků nebo další funkční změny při tomto zvýšení verze.

## 2.0.17 — 2026-11-30

- Sjednocena hlavička podle FamilyTree: schválená ikona aplikace, název a malá verze převzatá ze skutečně instalované verze. Akce „Nový lísteček“ přesunuta do horní části levého panelu (na dotykových zařízeních do stejné výsuvné karty); kategorie sdruženy do rozbalovací stromové sekce. Filtry, existující záznamy, stránkování a oprávnění zůstávají beze změny.

- Oprávnění Dashboard widgetu: počet řádků a sloupců je nově **globální administrátorské nastavení**; přidána serverová kontrola role admin (neoprávněný zápis HTTP 403) a oddělené API od osobních preferencí. Původní osobní klíče zůstávají zachovány, ale widget je nepoužívá.
- Rozšířeny české i anglické návody a README o tabulku „kdo co nastavuje, kde a kam se ukládá“; nová UI hlášení přeložena do 11 jazyků.

- Historický stav 2.0.17: levý panel byl na počítači trvale viditelný (od 2.0.21 jej lze zasouvat ouškem); výsuvná karta se používá pouze na dotykových telefonech a tabletech. Dlouhé názvy kategorií a voleb se zkracují výpustkou, celý název je v titulku.
- Výchozí filtr zobrazuje všechny aktivní přístupné lístečky, ale respektuje osobní stránkování (nově 24 na stránku). Volba „Bez stránkování“ zůstává samostatná a výslovně uložené preference včetně této volby se nemění.
- Nové osobní nastavení viditelnosti přiřazení, kategorie a termínu na lístečku. Skrytí je pouze vizuální a nemění vlastníka, sdílení, termíny, úkoly ani notifikace.
- Doplněny překlady do všech 11 jazyků; Core, HTML editor a databázové záznamy lístečků zůstávají nedotčeny.

- Opraveno překrývání přiřazených uživatelů/skupin a termínu tlačítky akcí v patičce lístečku (GitHub issue #3). Akce jsou nyní ve vlastním řádku, údaje se podle šířky lístečku zalamují; bez změn dat nebo oprávnění.

- Integrace jednotného About podle oficiálního balíčku Core 0.19.1: bindVisibility/getPolicy/mount/dialogs.open; bez duplicitní implementace oprávnění a kontroly verzí.
- Přizpůsobena navigace vzoru FamilyTree: na desktopu kompaktní postranní panel, na telefonu a tabletu výsuvná karta s bočním ouškem a clonou. Kategorie, filtry i osobní nastavení zůstávají dostupné.
- Upřesněn inventář a požadavky modernizace editoru pro budoucí Core. Migrace HTML/Markdown zatím není součástí 2.0.17.

- Filtry, kategorie a řazení přesunuty do přehledné levé navigace na počítači, na mobilu zůstává dosavadní výsuvná nabídka (GitHub issue #2).
- Správa stylů a nastavení aplikace přesunuty do spodní části nabídky; přidání lístečku zůstává v hlavní liště.
- Odstraněno duplicitní tlačítko kontroly aktualizací na GitHubu; About nadále vykresluje Shared App Core a dostává informace o vydavateli, webu a poděkování testerovi.
- NTFY a ostatní nastavení zůstávají individuální pro uživatele. Beze změn uložených tokenů, obsahu, sdílení, databáze a přístupových práv.
- Administrátorské volby nového About v Core je před vydáním nutné ověřit s aktuálními (nedodanými) zdroji. Migrace společného editoru není součástí této verze.

- Technické parametry ntfy jsou sbalené v rozbalovací části osobních notifikací; zapnutí kanálu ani uložená konfigurace se nemění.

## 2.0.16 — 2026-11-27

- Zpřísněno serverové ověřování sdílení: příjemce musí být existující uživatel nebo skupina Nextcloudu; neplatná oprávnění a neplatné přiřazení končí HTTP 400 bez uložení.
- Seznam příjemců sdílení již dostává pouze vlastník lístečku. Sdílenému uživateli zůstává jeho vlastní přístup ke čtení či úpravě podle oprávnění.
- Vyhledávání uživatelů a skupin nevrací kompletní seznam při prázdném/jednoznakovém dotazu nebo vyhledávání samotných zástupných znaků; požaduje alespoň dva skutečné znaky a omezuje počet výsledků.
- ntfy: ověřování cílové URL a tématu, zákaz nezabezpečeného HTTP při použití tokenu (včetně dříve uložených tokenů), zákaz přesměrování HTTP klienta a kontrola stavu odpovědi. HTTP bez tokenu zůstává povolené, avšak přenáší text notifikací nešifrovaně.
- Vstupní limity: prostý obsah lístečku maximálně 256 KiB, formátovaný HTML obsah editoru maximálně 256 KiB, omezené délky dalších polí a počet položek rozložení.
- Při odstranění lístečku se po úspěšném smazání z databáze odstraní také uložená formátovací data vlastníka. Smazání poznámky a sdílení je transakční.
- Opraveno nechtěné mazání přiřazených uživatelů při částečné aktualizaci lístečku; ošetřena také změna a explicitní odebrání termínu.
- Zachováno původní 11jazyčné XML, ikona a odkazy na screenshoty, které nejsou součástí žádného ZIPu. Všechny změny provedeny bez migrace databáze nebo zásahů do uložených dat.
- Před vydáním ověřena PHP/JS syntaxe, sestavení pro Publisher a lokální izolované testy přístupových práv. Plná integrace na Nextcloudu 35 vyžaduje test před vydáním.

## 2.0.15 — 2026-11-27

- Opraven pád aplikace na Nextcloudu 35: `PageController` používá podporované rozhraní `OCP\App\IAppManager` místo neexistujícího `OCP\IAppManager`.
- Doplněna předvydávací kontrola správného rozhraní pro dependency injection, kterou běžná kontrola PHP syntaxe neodhalí.
- Opraveny URL screenshotů na veřejně dostupnou cestu `hacesoft/nextcloud-stickynotes` v raw GitHubu. Původní obrázky i ikona zůstávají beze změny a mimo instalační balíček.
- Sjednocena verze JS/CSS a dokumentace, bez migrace databáze nebo změny uložených lístečků.

## 2.0.14 — 2026-11-12

- Rozšířena a přehledně naformátována metadata `info.xml`: názvy, souhrny a plné popisy ve všech 11 podporovaných jazycích; z nabídky Prostředky odstraněny tři nadbytečné odkazy na dokumentaci, domovská stránka zůstává.
- Tři existující screenshoty pro App Store přesunuty beze změny obrazových dat do `screenshot/01.png`, `02.png` a `03.png` v kořeni GitHub repozitáře.
- Odkazy v `appinfo/info.xml` vedou přímo na jejich veřejné HTTPS adresy; samostatné náhledy nejsou vyžadovány a v metadatech již nejsou.
- Odstraněny kopie prezentačních screenshotů z instalačního runtime balíčku; zůstávají pouze ve veřejných zdrojích.
- Upraveny README v CZ/EN a sestavení jednoho zdrojového ZIPu pro Publisher. Beze změny dat a databázového schématu.

## 2.0.13

- Kompaktnější správa kategorií, úprava kategorií dvojklikem nebo klávesou Enter při odpovídajícím oprávnění.
- Historie a nabídka dříve uložených názvů kategorií nezávislá na automatickém doplňování prohlížeče; nabídka se otevírá až při práci uživatele a využívá plnou šířku.
- Opravené načítání lístečků po odpovědi API a lepší informace o dočasné nedostupnosti dat.
- Zachován existující obsah lístečků, sdílení, ikony i formát uložených dat; bez migrace obsahu.
- Opravená česká a anglická dokumentace: pro uživatele je primární instalace podepsaného balíčku z App Store; `install.sh` je jen pro vývojáře.
- Nextcloud 35, PHP 8.3+, Hacesoft Shared App Core 0.18.8+.

## 2.0.12 — 2026-10-20

- Nextcloud 35 a PHP 8.3+.
- Minimálně Hacesoft Shared App Core 0.18.8.
- Beze změny formátu uložených poznámek.
