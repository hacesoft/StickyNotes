[🇨🇿 **Česky**](../cz/SETTINGS_CZ.md) | [🇬🇧 English](../en/SETTINGS.md)

# Nastavení aplikace

[Česky](SETTINGS_CZ.md) | [English](../en/SETTINGS.md) | [← Dokumentace](../cz/README_CZ.md)

Nastavení aplikace se otevírá pomocí **ozubeného kolečka**. Správa kategorií a vzhledu je oddělená od běžného nastavení aplikace.

## Přístup a viditelnost – pouze správce (2.0.26)

Před záložkou **O aplikaci** je nová záložka **Přístup a viditelnost**, kterou vidí **jen správci Nextcloudu**. Jediným uložením lze nastavit viditelnost následujících částí pro běžné uživatele:

| Volba | Výchozí stav | Význam |
|---|---|---|
| Widget | Skryto | Správce může kartu zpřístupnit ke čtení; změna globálních řádků/sloupců zůstává **jen pro správce** |
| Rozložení aplikace | Viditelné | Osobní nastavení vzhledu, stránkování a údajů na lístečku |
| Oznámení | Viditelné | Hlavní přepínač viditelnosti karty, ne vypínač doručování |
| └ Oznámení Nextcloud | Viditelné | Samostatná podsekce osobních oznámení Nextcloudu |
| └ Oznámení ntfy | Viditelné | Samostatná podsekce serveru, tématu, tokenu a testování ntfy |
| Omezit O aplikaci pouze na správce | Vypnuto (`all`) | Po zapnutí (`admin`) vidí běžný uživatel **omezené O aplikaci**, správce plné; ostatních aplikací se volba netýká |

Při skrytí karty nebo podsekce se její **uložené osobní nastavení ani token nemaže a vypnutím viditelnosti se nezastavuje odesílání oznámení**. Správce má přístup ke všem kartám. Server kromě skrytí UI také odmítá změny globálních hodnot běžným uživatelem a ignoruje pokusy přepisovat zakázané osobní volby přímým API požadavkem.

Viditelnost Widgetu, Rozložení a Oznámení se ukládá do globální konfigurace `hc_stickynotes` pod `settings_visibility_v1`. **Omezení About se ukládá jen v aplikaci Sticky Notes** jako `hc_stickynotes/core_about_visibility` (`all` nebo `admin`) přes její vlastní administrátorské API. Core 0.20.9 pravidlo načítá a zobrazuje plnou či omezenou kartu. Ostatní aplikace Hacesoft ani technická oprávnění Core se nemění.

Tato funkce neomezuje uživateli přístup k lístečkům, nevytváří nové oprávnění k jejich čtení ani nemění nastavení oznámení ostatních účtů. Jde pouze o práva upravovat nastavení a jeho dostupnost v rozhraní.

## Nastavení Dashboard widgetu – pouze správce

**Počet sloupců (1–4) a řádků (1–6) widgetu** může změnit jen správce Nextcloudu. Nastavení se nachází v aplikaci Žluté lístečky → **Nastavení → Widget** a platí společně pro všechny účty. Běžný uživatel kartu Widget standardně neuvidí; správce mu ji může povolit jen ke čtení. API změnu vždy odmítne (HTTP 403). Ukládá se do **globální konfigurace aplikace**, nikoli do osobních preferencí. Výchozí hodnoty jsou **2 sloupce × 4 řádky**.

Dřívější osobní hodnoty `widget_columns` a `widget_rows` zůstávají nedotčené, ale nové vydání je již nepoužívá. Po změně rozměrů se widget na nástěnce projeví při dalším načtení.

**Pozor:** Tím není zakázána běžná osobní správa Dashboardu v Nextcloudu (například přidání/odebrání widgetu). Správce řídí pouze společné rozložení widgetu Sticky Notes.

## Stránkování a rozložení

Každý uživatel má vlastní volbu počtu lístečků na stránku (12, 24, 36, 48, 72 nebo **Bez stránkování**). Nový účet má výchozích **24 na stránku**; dříve uložená volba se aktualizací nemění. Filtr **Všechny** zobrazuje všechny aktivní dostupné lístečky napříč stránkami, nikoli neomezené množství na jedné stránce. Stránkování platí stejně pro všechny filtry, kategorie i vyhledávání. Nastavit lze také šířku pracovní plochy. Aplikace obsahuje responzivní chování hlavní stránky, filtrů, stránkování, nastavení, kategorií a dialogů. Na úzkém telefonu se hlavní seznam přepne na jeden sloupec a prvky se nesmí roztahovat mimo viewport.

Responzivní rozhraní se přizpůsobuje telefonu, tabletu i počítači.

## Notifikace

Každý uživatel má vlastní notifikační nastavení. Může samostatně zapnout interní Nextcloud notifikace a volitelné ntfy. Pro ntfy lze zadat server, topic a volitelný access token a konfiguraci ověřit tlačítkem **Odeslat testovací notifikaci**.

Dále lze vybírat události: přímé přiřazení, přiřazení skupině, sdílení, dokončení/znovuotevření úkolu a upozornění na termín 24 hodin, 1 hodinu a v okamžiku termínu. Podrobnosti jsou v [Notifikace](../cz/NOTIFICATIONS_CZ.md).

## Vzhled lístečků

Aplikace podporuje volitelný přirozený náklon a stíny lístečků. Kategorie mohou mít vlastní barvy, ikony a styly. Správa kategorií je podrobněji popsána v [Kategorie a vzhled](../cz/CATEGORIES_CZ.md).

## Nápověda

Volba **Zobrazit podrobnou nápovědu** zobrazí doplňující vysvětlení u nastavení.

## O aplikaci

Kartu **O aplikaci / About** vykresluje HC Shared App Core 0.20.9+. Správce v záložce **Přístup a viditelnost** nastaví omezení **pouze pro Sticky Notes** (`core_about_visibility=all|admin`). Ostatní aplikace ani technické oprávnění Core se nemění. Uživatel při omezení uvidí uzamčenou kartu.

Při režimu **„Pouze správci“** vidí běžný uživatel omezené About s informací o uzamčení; plný obsah a administrátorská nastavení zůstávají dostupné jen oprávněnému uživateli. Oprávnění a vlastní omezený obsah zajišťuje Core 0.20.9; Sticky Notes pouze ukládají volbu pro své ID aplikace.


## Přehled odpovědností a ukládání nastavení

| Volba | Kdo ji nastavuje | Kde | Kam se ukládá | Výchozí stav |
|---|---|---|---|---|
| Počet sloupců/řádků Dashboard widgetu | **Pouze správce Nextcloudu** | Nastavení → Widget | Globální `app_config` Sticky Notes (`widget_columns`, `widget_rows`) | 2 × 4 |
| Počet lístečků na stránku | Každý uživatel zvlášť | Nastavení → Rozložení / ovládání stránkování | Osobní `user_config` (`page_size`) | 24 |
| Filtr „Všechny“, vyhledávání a kategorie | Každý uživatel | Levý panel | Aktuální zobrazení; filtr nepřepisuje data ani stránkování | Všechny aktivní přístupné lístečky |
| Zobrazení přiřazení, kategorie a termínu na lístečku | Každý uživatel zvlášť | Nastavení → Rozložení | Osobní `user_config` (`show_assignees`, `show_categories`, `show_due_dates`) | Zobrazeno |
| Náklon, stín, šířka pracovní plochy a řazení | Každý uživatel zvlášť | Nastavení → Rozložení / levý panel | Osobní `user_config` | Osobní výchozí hodnoty |
| ntfy, token, Nextcloud notifikace a události | Každý uživatel zvlášť | Nastavení → Notifikace | Osobní konfigurace, ntfy token šifrovaný | ntfy vypnuto |
| Systémové kategorie a jejich styl | Správce Nextcloudu | Správa kategorií | Sdílené údaje / konfigurace aplikace | Dle správce |
| Osobní kategorie a jejich styl | Vlastník kategorie | Správa kategorií | Osobní data / konfigurace | Dle uživatele |
| Omezení About jen pro Sticky Notes | **Pouze správce Nextcloudu** | Přístup a viditelnost | `hc_stickynotes/core_about_visibility` | Vypnuto (`all`) |

Žádné nastavení vzhledu nesmí změnit obsah lístečků, jejich vlastníka, sdílení ani oprávnění. Přepnutí filtru „Všechny“ **neznamená** zapnutí režimu „Bez stránkování“. Aktualizace respektuje dříve uložené osobní `page_size` včetně výslovně zvolené nuly (bez stránkování).

## Levý panel: kategorie a filtry (2.0.19)

Na počítači lze levý panel zasunout či vysunout pomocí ouška. Je-li otevřený, je samostatně svisle posouvatelný; stav se ukládá pro každého uživatele. Nabízí tlačítko **Nový lísteček** přes celou šířku panelu a dvě nezávislé rozbalovací skupiny:

- **Kategorie** – Všechny kategorie a vytvořené systémové či osobní kategorie. Výběr kategorie omezuje zobrazené lístečky, kategorie samotné se tím nemění.
- **Filtry** – Vše, Moje lístečky, Přiřazené mně, Sdílené a Hotovo; navíc řazení, počet lístečků na stránku a vyhledávání.

Filtr **Vše** znamená všechny aktivní dostupné lístečky, ale stále platí osobní volba stránkování (výchozích 24). Obě skupiny lze nezávisle sbalit. Při dlouhých názvech se v panelu zobrazují tři tečky a úplný název kategorie je dostupný v nápovědě po najetí. Na telefonu a tabletu se celý panel otevírá jako výsuvná karta. Nejde o nové oprávnění ani změnu uživatelských dat.


### Desktopový panel (2.0.21)

Levý panel lze vysunout/zasunout ouškem. Preference se ukládá do uživatelského nastavení Nextcloudu (`sidebar_expanded`) a je individuální, nikoli globální nebo pouze v prohlížeči. Samostatný endpoint `/api/settings/sidebar` mění výhradně tuto hodnotu. Záložku O aplikaci včetně omezené karty vykresluje Shared App Core.

### O aplikaci (2.0.22)

Otevři **Nastavení aplikace → O aplikaci**. V levém menu už není druhá samostatná položka. Core 0.20.9+ vykreslí plnou nebo omezenou kartu podle **samostatné hodnoty `hc_stickynotes/core_about_visibility`** (`all` / `admin`), kterou mění správce v záložce **Přístup a viditelnost**. Nejde o globální přepínač pro ostatní aplikace.
