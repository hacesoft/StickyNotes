[🇨🇿 **Česky**](UPDATE_CZ.md) | [🇬🇧 English](../en/UPDATE.md)

# Aktualizace Žlutých lístečků – verze 2.0.33

**Doporučeno (App Store):** Zálohujte databázi Nextcloudu i data aplikace. Ověřte, že Hacesoft Shared App Core 0.20.9+ je zapnuté, a aktualizujte oficiálně podepsané vydání pomocí **Nextcloud → Aplikace → Aktualizace**. Nesnažte se nahradit instalaci spravovanou App Store soubory ze zdrojového ZIPu GitHubu.

**Pouze pro vývojáře (vlastní Docker nasazení):** Pokud záměrně spravujete Dockerové prostředí podle [vývojářského instalačního návodu](INSTALL_CZ.md), vytvořte obnovitelnou zálohu databáze a runtime souborů a mimo `custom_apps/` z rozbaleného zdrojového balíčku spusťte `sudo sh install.sh`. Skript zachovává staré databázové záznamy, ale nemigruje je. Při přerušení viz [obnova](OPRAVA_INSTALACE.md). Nejde o univerzální aktualizační postup pro Nextcloud.


Od verze **2.0.27** používá aplikace nativní migrace Nextcloudu (`lib/Migration/`) a kontrolu databázového schématu. Při chybě aktualizace zkontrolujte log Nextcloudu a [postup diagnostiky a obnovy](OPRAVA_INSTALACE.md). Dostupné příkazy OCC ověřte přes `occ list`; **nepředpokládejte**, že existuje `migrations:migrate`. Nikdy nemažte tabulky jako způsob opravy aktualizace.
