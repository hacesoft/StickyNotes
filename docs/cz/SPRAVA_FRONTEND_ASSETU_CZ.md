# Správa CSS a JavaScriptu – trvalý standard HaCeSOFT

**Platí od Sticky Notes 2.0.31.** Verze aplikace se zapisuje do `src/appinfo/info.xml`, dokumentace a názvů vydávacích archivů, **nikoli do CSS/JS názvů**.

## Přesně čtyři soubory se stálým názvem

- `src/css/style.css`
- `src/js/app.js`
- `src/js/dashboard.js`
- `src/js/hc-core-guard.js`

Tyto názvy se při dalších aktualizacích nemění; přepisuje se pouze obsah. Nepřidávejte do `src/css/` nebo `src/js/` další kopie s číslem verze.

## Cache Nextcloudu

`style.css`, `dashboard.js` a `hc-core-guard.js` načítá Nextcloud nativně přes `Util::addStyle()` / `Util::addScript()` a jeho vlastní zneplatnění cache při aktualizaci aplikace.

Hlavní `app.js` se kvůli ověření Shared App Core načítá dynamicky přes `hc-core-guard.js`. Guard zachovává explicitní parametr **`?v=<verze aplikace>`** ze serverového `appVersion`. URL tedy při vydání nové verze dostane nový parametr, i když název souboru zůstává stejný. Nepřidávejte ručně verzovaný název souboru.

## Jednorázový přechod ze starších verzí

`sudo sh install.sh` a `sh build-release.sh` nejprve ověří přítomnost všech čtyř stálých souborů a odkazy z PHP šablon, controlleru a Dashboard widgetu. **Teprve potom** přesunou pouze známé historické soubory rodin `style-<verze>.css`, `app-<verze>.js`, `dashboard-<verze>.js` a `hc-core-guard-<verze>.js` ze `src/` do lokálního adresáře `.hc-asset-archives/<čas>/` (ignorovaného Gitem).

**Staré soubory se neodstraňují bez zálohy.** Neznámý název, symbolický odkaz nebo neaktuální PHP reference instalaci bezpečně zastaví. Čištění neotevírá databázi, konfiguraci ani obsah lístečků.

Ruční kontrola a archivace ve vývojovém checkoutu:

```sh
python3 scripts/verify-versioned-assets.py --root .
sh scripts/archive-versioned-assets.sh .
python3 scripts/verify-versioned-assets.py --root .
```

Nebo `python3 scripts/verify-versioned-assets.py --root . --prune`. Přípona `--prune` zde znamená **archivaci**, nikoli smazání.

**GitHub Desktop:** po převodu musí být staré sledované CSS/JS viditelné jako `Deleted` a čtyři nové stálé soubory jako `Added`. Změny zahrňte do jednoho commitu. Pouhé rozbalení ZIPu ani přidání nových souborů samo staré soubory v Git repozitáři neodstraní. Staré verze lze obnovit z lokálního archivu nebo Git historie.

Tento nástroj je určen pro vývojový projekt, ne pro ruční práci uvnitř živé instalace `custom_apps`. Oficiální aktualizace se provádí podepsaným balíčkem přes Nextcloud App Store; vývojářský instalátor používá izolovanou instalaci a kontrolu skutečného cílového adresáře.

## Kontrola úplnosti archivů

Vývojový projektový archiv `-RAW-SOURCE.zip` i následné ověřené zdrojové a instalační výstupy musejí zachovat **přesně čtyři stálé soubory** bez historických duplicit. Každá aktivní reference v PHP musí mířit na existující soubor. Původní ikona musí zůstat beze změny, externí screenshoty se nepřibalují a databázová schémata se spravují nativními migracemi. Verzované názvy runtime CSS/JS se již nepovolují.
