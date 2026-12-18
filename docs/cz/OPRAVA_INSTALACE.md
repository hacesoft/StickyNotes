[🇨🇿 **Česky**](OPRAVA_INSTALACE.md) | [🇬🇧 English](../en/INSTALLER_RECOVERY.md)

# Lístečky: opakovatelná instalace na NC35

> **Pouze pro vývojářské Docker nasazení:** nejde o instalaci ani opravu přes App Store. Pro běžnou instalaci použijte Nextcloud → Aplikace.


Po rozbalení úplného zdrojového balíčku do příslušného adresáře NAS spusťte pouze:

```sh
sudo sh install.sh
```

Instalátor při každém spuštění ověří strukturu databáze. **Samotný `install.sh` tabulky nevytváří**; vytváření bezpečně doplnitelných tabulek, sloupců a indexů zajišťují nativní migrace Nextcloudu. Skript nepřevádí řádky mezi tabulkami, nevolá `migrations:migrate` ani globální `occ upgrade` a nemaže uživatelské záznamy. Lístečky používají tabulky `hc_stickynotes_*`. Instalátor u starých tabulek `stickynotes_*` kontroluje nanejvýš jejich existenci; jejich řádky nečte ani nekopíruje. Pokud cílová tabulka chybí u již instalované aplikace nebo existuje její starý protějšek, instalace se zastaví před změnou kódu; cílovou tabulku obnovte ze zálohy databáze. Nextcloud přidává názvům tabulek nakonfigurovaný systémový prefix (často `oc_`); skutečná hodnota závisí na konkrétní instalaci.

**Přerušená instalace:** Při chybě skript obnoví předchozí běhový kód, stav zapnutí a uloženou verzi aplikace; u samostatného svazku také kód cronu. Záloha kódu zůstane v `<datadirectory>/hc-core-deployment-backups/`. Doplněné schéma databáze se nevrací, uložené řádky zůstávají zachované. Chyba vypíše celý protokol a instalace skončí neúspěchem. Po odstranění příčiny spusťte `sudo sh install.sh` znovu.

Před nasazením nad živá data ponechte existující zálohu databáze. Výsledek chování v prohlížeči, přístupová práva a funkčnost úloh ověřte na NASu; místní testy nenahrazují provozní ověření.

## Závazné umístění pracovních souborů

`custom_apps` je výhradně produkční adresář: obsahuje pouze živou složku přesně pojmenovanou podle App ID. Instalátor před prvním `occ` pomocí `scripts/custom-apps-safety.sh` přesune dřívější chybné kopie našich aplikací s duplicitním `appinfo/info.xml` do `<datadirectory>/hc-core-deployment-backups/custom-apps-quarantine/`; nemaže je. Nový kód kontroluje v `/tmp` a při chybě uklidí své pracovní adresáře. Zálohy zůstávají mimo `custom_apps`. Stejné pravidlo platí i pro samostatný cron svazek.


### Nativní migrace Nextcloudu od verze 2.0.27

Čtyři tabulky `hc_stickynotes_*` se při instalaci z App Storu nebo přes OCC nově vytvářejí verzovanou migrací v `lib/Migration/Version2000Date20261202000000.php`. Kroky `install` a `post-migration` ověřují tabulky, sloupce, indexy i primární klíče. Vývojářský `install.sh` používá nativní migrace OCC, pomocný `scripts/ensure-schema.php` není součástí běžné instalace. Neúplné schéma dříve používané databáze se neobnovuje potichu prázdnými tabulkami, ale hlásí se k ruční diagnostice. Před aktualizací proveďte konzistentní zálohu.

### Vývojářská instalace na Nextcloudu 35 (2.0.44)

`sudo sh install.sh` spustí nativní migrace a repair kroky přes `occ app:enable` a případný cílený upgrade aplikace přes `IAppManager::upgradeApp`. Nevolá `occ migrations:migrate`, který v některých instalacích není dostupný. Po aktivaci nezávisle a **pouze pro čtení** ověří všech pět tabulek, sloupce, primární klíče a indexy. Při selhání obnoví původní kód a evidovanou verzi. Nativní databázové migrace ale mohou zůstat provedené i po návratu kódu; proto je nutná ověřená záloha databáze.


Po záloze a aktualizaci ověřte pátou tabulku `hc_stickynotes_history`, unikátní index `hc_sn_hist_rev` a registraci `TrashCleanupJob`. Vyzkoušejte změnu sdíleného lístečku z druhého účtu a obnovu vlastníkem. Před zapnutím úklidu zkontrolujte běh úloh Nextcloudu a zálohu.
