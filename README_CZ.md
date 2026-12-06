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

## Rozložení aplikace

Hlavička zobrazuje schválenou ikonu, název a **skutečně nainstalovanou verzi**. Tlačítko **Nový lísteček** je na začátku levého panelu. Kategorie jsou v rozbalovací části **Kategorie**; kliknutím na její záhlaví lze celý seznam sbalit a znovu rozbalit. Výběr „Všechny kategorie“ neomezuje poznámky podle kategorie. Samotné filtrování zůstává samostatné a stránkování respektuje osobní předvolbu.

Na počítači se levý panel otevírá a zavírá bočním ouškem; v otevřeném stavu je svisle posouvatelný a jeho stav se pamatuje pro každý účet Nextcloudu. Na dotykovém telefonu/tabletu se otevírá jako výsuvná karta. Změny rozložení nemažou ani neupravují uložené lístečky, jejich sdílení a nastavení.

## Snímky obrazovky

Snímky obrazovky jsou dostupné samostatně na GitHubu; **nejsou přibalené do instalace ani do vývojového projektového ZIPu**.

![Přehled Žlutých lístečků](https://raw.githubusercontent.com/hacesoft/nextcloud-stickynotes/main/screenshot/01.png)

![Mobilní rozhraní](https://raw.githubusercontent.com/hacesoft/nextcloud-stickynotes/main/screenshot/02.png)

![Editor lístečku a úkolu](https://raw.githubusercontent.com/hacesoft/nextcloud-stickynotes/main/screenshot/03.png)

## Jak začít

Oficiální podepsané vydání instalujte prostřednictvím [katalogu aplikací Nextcloud](https://apps.nextcloud.com/apps/hc_stickynotes) ve správě **Nextcloud → Aplikace**. Požadavky: **Nextcloud 35**, **PHP 8.3+** a samostatně nainstalovaný **[Hacesoft Shared App Core](https://github.com/hacesoft/core) 0.20.9+**.

Na GitHubu jsou zdrojové kódy. Skript `sudo sh install.sh` slouží **výhradně vývojářům a správcům odpovídajícího Docker nasazení**, nikoli běžným uživatelům. Viz [návod k instalaci](docs/cz/INSTALL_CZ.md).

## Podrobná dokumentace

- [Základy práce s lístečky](docs/cz/USER_GUIDE_CZ.md) · [Editor](docs/cz/EDITOR_CZ.md)
- [Kategorie a vzhled](docs/cz/CATEGORIES_CZ.md) · [Sdílení a přiřazování](docs/cz/SHARING_CZ.md)
- [Widget nástěnky](docs/cz/DASHBOARD_CZ.md) · [Nastavení](docs/cz/SETTINGS_CZ.md)
- [Oznámení a připomínky](docs/cz/NOTIFICATIONS_CZ.md) · [Mobilní rozhraní](docs/cz/MOBILNI_LAYOUT.md)
- [Instalace](docs/cz/INSTALL_CZ.md) · [Aktualizace](docs/cz/UPDATE_CZ.md)
- [Veškerá dokumentace](docs/cz/README_CZ.md) · [Dokumentace pro vývojáře](docs/cz/DEVELOPMENT_CZ.md)

**Správa CSS/JS se stálými názvy:** [Správa frontendových souborů a odstranění starých verzí](docs/cz/SPRAVA_FRONTEND_ASSETU_CZ.md).

## Projekt

[Nextcloud App Store](https://apps.nextcloud.com/apps/hc_stickynotes) · [Historie změn](CHANGELOG.cs.md) · [Nahlásit chybu](https://github.com/hacesoft/StickyNotes/issues) · [Licence (AGPL-3.0-or-later)](LICENSE)

## Aktuální chování (2.0.33)

Levý panel lze na počítači zasouvat; na dotykových zařízeních funguje jako výsuvná nabídka. Správcovská karta **Přístup a viditelnost** nastavuje dostupnost karet a nezávislé omezení About pouze pro Sticky Notes (`core_about_visibility`); plnou nebo omezenou kartu vykresluje Core 0.20.9+ v Nastavení aplikace.

CSS a JavaScript používají stálé názvy (`style.css`, `app.js`, `dashboard.js`, `hc-core-guard.js`). Databázové schéma vytvářejí nativní migrace Nextcloudu. Na mobilu se nástěnka svisle posouvá tažením po ploše lístečku; úchop **⠿** slouží pouze ke změně pořadí při ručním řazení. Historie změn je v [changelogu](CHANGELOG.cs.md).
