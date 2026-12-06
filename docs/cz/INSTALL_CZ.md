[🇨🇿 **Česky**](INSTALL_CZ.md) | [🇬🇧 English](../en/INSTALL.md)

# Instalace Žlutých lístečků – verze 2.0.33

## Doporučeno: podepsané vydání z Nextcloud App Store

Žluté lístečky se pro běžný provoz **instalují a aktualizují přes Nextcloud → Aplikace**. Po zveřejnění `hc_stickynotes` v [Nextcloud App Store](https://apps.nextcloud.com/) postupujte takto:

1. Ověřte **Nextcloud 35** a **PHP 8.3+**. Zálohujte databázi a soubory Nextcloudu.
2. Nejprve nainstalujte a zapněte [Hacesoft Shared App Core](https://github.com/hacesoft/core) (`hc_shared_app_core`) **0.20.9+**. Core je samostatná povinná aplikace.
3. Ve správě **Aplikace** vyhledejte **Sticky Notes / Žluté lístečky** (`hc_stickynotes`), nainstalujte je a zapněte.
4. Ověřte existující lístečky, kategorie, sdílení, připomínky a widget Dashboardu u odpovídajících uživatelů.
5. Další aktualizace instalujte opět přes **Aplikace**, vždy po zálohování.

Než se aplikace v obchodě objeví, musí správce projektu dokončit její zveřejnění. Veřejný *zdrojový ZIP* z GitHubu ani lokálně vytvořený runtime archiv nejsou podepsaným balíčkem z App Store. Tyto balíčky nezaměňujte.

## Pouze pro vývojáře: vlastní Docker nasazení

Následující postup **není určen běžným správcům Nextcloudu**, funguje jen v odpovídajícím **Dockerovém prostředí**. `sudo sh install.sh` vyžaduje oprávnění root na hostiteli a přístup k Dockeru; není to univerzální instalátor pro běžný Nextcloud nebo sdílený hosting.

1. Vytvořte společnou obnovitelnou zálohu databáze a runtime souborů. Nemažte existující tabulky `stickynotes_*` ani `hc_stickynotes_*`.
2. Prostudujte `install.sh`, pomocné skripty, očekávané kontejnery a instalaci Core. Ověřte, že nasazení odpovídá konkrétnímu instalátoru.
3. Rozbalte vývojový projektový archiv `hc_stickynotes-2.0.33-RAW-SOURCE.zip` **mimo** `custom_apps/`. Jde o neověřený vývojový vstup, **nikoli** veřejné vydání pro GitHub. Z kořene projektu pak spusťte:

```sh
sudo sh install.sh
```

Instalátor ověřuje Core a syntaxi PHP, zálohuje předchozí kód, nasazuje aplikaci do webového a případně cron kontejneru a kontroluje stav databázového schématu. Nemigruje řádky ze starých tabulek `stickynotes_*` do `hc_stickynotes_*`. Při chybějící cílové tabulce a možných starých datech instalaci zastaví. [Obnova po přerušené instalaci](OPRAVA_INSTALACE.md).

Lokálně sestavené runtime ZIP/TAR.GZ obsahují kořenový adresář `hc_stickynotes/` a jsou **nepodepsané sestavovací výstupy**, nikoli instalační balíčky pro koncové uživatele. Pomocný `build-release.sh` kvůli kompatibilitě se sestavovacím procesem vytváří i lokální **neověřenou** projekci `-full-source.zip`. **Tento lokální soubor se nesmí předávat jako schválené vydání ani nahrávat přímo na GitHub.** Veřejný `-full-source.zip` smí pocházet až z úspěšně ověřeného vydání.

Také `sudo sh uninstall.sh` je **vývojářský skript pro Docker**. Před použitím prostudujte volby; výchozí cesta odstraňuje kód a registrovanou úlohu aplikace, ale ponechává databázové záznamy. U běžné instalace z App Store používejte správu **Aplikace** a respektujte její upozornění při odinstalaci.


**Databázová instalace od 2.0.27:** Schéma zajišťují nativní migrace Nextcloudu v `lib/Migration`, včetně kontrolního kroku po instalaci a aktualizaci. Vývojářský instalátor spouští migrace prostřednictvím `occ app:enable` (případně cíleného upgradu aplikace) a následně pouze pro čtení ověří všechny tabulky, sloupce a indexy; nepoužívá nepodporovaný `occ migrations:migrate`.
