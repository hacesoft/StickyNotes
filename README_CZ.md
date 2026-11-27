# Hacesoft Sticky Notes – Žluté lístečky pro Nextcloud

**Česky** · [English](README.md)

**Žluté lístečky (Sticky Notes)** umožňují vytvářet barevné poznámky a jednoduché úkoly přímo v Nextcloudu. Poznámky můžete třídit do kategorií, sdílet s uživateli nebo skupinami, přiřazovat jako úkoly a zobrazovat na nástěnce Nextcloudu.

## Co aplikace umí

- **Poznámky a úkoly:** editor formátovaného textu, priority, termíny, připnutí a dokončování úkolů.
- **Kategorie a vzhled:** vlastní a systémové kategorie, barvy a vzhled lístečků.
- **Sdílení a přiřazování:** přístup uživatelů a skupin Nextcloudu, dostupná práva pro čtení a úpravy.
- **Připomínky:** nastavitelná oznámení Nextcloudu a volitelné zprávy přes ntfy.
- **Nástěnka:** vybrané lístečky přímo na Nextcloud Dashboardu.
- **Pohodlné ovládání:** hledání, filtry, řazení, vlastní pořadí a responzivní rozhraní.
- **Jazyky:** 11 jazyků rozhraní, náhradním jazykem je angličtina.

## Snímky obrazovky

Snímky obrazovky jsou dostupné samostatně na GitHubu; **nejsou přibalené k aplikaci ani ke zdrojovému ZIPu pro Publisher**.

![Přehled Žlutých lístečků](https://raw.githubusercontent.com/hacesoft/nextcloud-stickynotes/main/screenshot/01.png)

![Mobilní rozhraní](https://raw.githubusercontent.com/hacesoft/nextcloud-stickynotes/main/screenshot/02.png)

![Editor lístečku a úkolu](https://raw.githubusercontent.com/hacesoft/nextcloud-stickynotes/main/screenshot/03.png)

## Jak začít

Oficiální podepsané vydání instalujte prostřednictvím [katalogu aplikací Nextcloud](https://apps.nextcloud.com/apps/hc_stickynotes) ve správě **Nextcloud → Aplikace**. Požadavky: **Nextcloud 35**, **PHP 8.3+** a samostatně nainstalovaný **[Hacesoft Shared App Core](https://github.com/hacesoft/core) 0.18.8+**.

Na GitHubu jsou zdrojové kódy. Skript `sudo sh install.sh` slouží **výhradně vývojářům a správcům odpovídajícího Docker nasazení**, nikoli běžným uživatelům. Viz [návod k instalaci](docs/cz/INSTALL_CZ.md).

## Podrobná dokumentace

- [Základy práce s lístečky](docs/cz/USER_GUIDE_CZ.md) · [Editor](docs/cz/EDITOR_CZ.md)
- [Kategorie a vzhled](docs/cz/CATEGORIES_CZ.md) · [Sdílení a přiřazování](docs/cz/SHARING_CZ.md)
- [Widget nástěnky](docs/cz/DASHBOARD_CZ.md) · [Nastavení](docs/cz/SETTINGS_CZ.md)
- [Oznámení a připomínky](docs/cz/NOTIFICATIONS_CZ.md) · [Mobilní rozhraní](docs/cz/MOBILNI_LAYOUT.md)
- [Instalace](docs/cz/INSTALL_CZ.md) · [Aktualizace](docs/cz/UPDATE_CZ.md)
- [Veškerá dokumentace](docs/cz/README_CZ.md) · [Dokumentace pro vývojáře](docs/cz/DEVELOPMENT_CZ.md)

## Projekt

[Nextcloud App Store](https://apps.nextcloud.com/apps/hc_stickynotes) · [Historie změn](CHANGELOG.cs.md) · [Nahlásit chybu](https://github.com/hacesoft/StickyNotes/issues) · [Licence (AGPL-3.0-or-later)](LICENSE)
