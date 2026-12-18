[🇨🇿 **Česky**](UPDATE_CZ.md) | [🇬🇧 English](../en/UPDATE.md)

# Aktualizace Žlutých lístečků – verze 2.0.44

**Doporučeno (App Store):** Zálohujte databázi Nextcloudu i data aplikace. Ověřte, že Hacesoft Shared App Core 0.20.9+ je zapnuté, a aktualizujte oficiálně podepsané vydání pomocí **Nextcloud → Aplikace → Aktualizace**. Nesnažte se nahradit instalaci spravovanou App Store soubory ze zdrojového ZIPu GitHubu.

**Pouze pro vývojáře (vlastní Docker nasazení):** Pokud záměrně spravujete Dockerové prostředí podle [vývojářského instalačního návodu](INSTALL_CZ.md), vytvořte obnovitelnou zálohu databáze a runtime souborů a mimo `custom_apps/` z rozbaleného zdrojového balíčku spusťte `sudo sh install.sh`. Skript zachovává staré databázové záznamy, ale nemigruje je. Při přerušení viz [obnova](OPRAVA_INSTALACE.md). Nejde o univerzální aktualizační postup pro Nextcloud.


Od verze **2.0.27** používá aplikace nativní migrace Nextcloudu (`lib/Migration/`) a kontrolu databázového schématu. Při chybě aktualizace zkontrolujte log Nextcloudu a [postup diagnostiky a obnovy](OPRAVA_INSTALACE.md). Dostupné příkazy OCC ověřte přes `occ list`; **nepředpokládejte**, že existuje `migrations:migrate`. Nikdy nemažte tabulky jako způsob opravy aktualizace.


## 2.0.39

Oprava kroku 15/19 na Nextcloudu 35. Původní migrace 2000Date20261216140000 používá pro povinný sloupec `repeat_rule` výchozí hodnotu `none`. Původní úkoly zůstávají bez opakování. Po neúspěšné instalaci 2.0.38 použijte celý nový balíček bez odinstalace a ručních změn databáze.

## 2.0.38

Po záloze a aktualizaci ověřte vypnuté opakování na původních lístečcích. Zkontrolujte termín po otevření editoru, vytvoření šablony, obnovu z koše a export s následným importem testovacích dat. Při návratu ke staršímu kódu použijte konzistentní zálohu. Starší verze neznají stavy šablon 4 a 5 ani opakování.

## 2.0.37

Po záloze a aktualizaci ověřte pátou tabulku `hc_stickynotes_history`, unikátní index `hc_sn_hist_rev` a registraci `TrashCleanupJob`. Vyzkoušejte změnu sdíleného lístečku z druhého účtu a obnovu vlastníkem. Před zapnutím úklidu zkontrolujte běh úloh Nextcloudu a zálohu.

**Historie verzí 🕘** je na vlastních běžných i dokončených lístečcích. Vyberte předchozí verzi podle čísla, času změny a účtu, který změnu provedl. Náhled zobrazí prostý text. Po potvrzení se obnoví název, obsah i formátování. Příjemci uvidí obnovený obsah podle aktuálních práv. Sdílení, kategorie, termín a dokončení se nemění. Stav před obnovou lze obnovit stejným postupem.

Každý lísteček má nejvýše 20 předchozích verzí obsahu od první úpravy po aktualizaci. Změny samotného stavu, přesuny a ukládání beze změny obsahu nevytvářejí snímek. Starší revize proto nemusí mít souvislá čísla. Pro přístup k historii položku nejprve vraťte z koše nebo archivu.

**Nastavení → Přístup a viditelnost → Koš.** Automatické mazání je vypnuté. Správce může pro všechny účty potvrdit 30, 60 nebo 90 dní. Lhůta běží od pozdějšího z okamžiků přesunu do koše a zapnutí nebo změny lhůty. Hodinová úloha Nextcloudu trvale odstraní nejvýše 50 prošlých položek za běh včetně jejich historie, formátování, sdílení a přiřazení. Vypnutí zastaví další plánovaný úklid. Vyprázdněné položky lze získat jen ze zálohy.

## 2.0.36

Nativní migrace přidá do tabulky lístečků sloupec `storage_state` s výchozí hodnotou 0. Po aktualizaci ověřte se dvěma účty přesun sdíleného dokončeného úkolu do archivu, koše a zpět. Starší kód stav ignoruje a může skryté lístečky znovu zpřístupnit. Pro návrat použijte konzistentní zálohu.
