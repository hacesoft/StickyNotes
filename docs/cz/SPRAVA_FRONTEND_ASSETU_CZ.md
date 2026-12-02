# Správa CSS a JavaScriptu při vydávání

Verze aplikace je jediný zdroj pravdy: `src/appinfo/info.xml` (`<version>`).

## Přesně čtyři aktuální soubory

Pro vydání **2.0.30** smí instalační zdrojový adresář obsahovat pouze:

- `src/css/style-2.0.30.css`
- `src/js/app-2.0.30.js`
- `src/js/dashboard-2.0.30.js`
- `src/js/hc-core-guard-2.0.30.js`

**Staré soubory z předchozích verzí v těchto složkách neuchovávat.** Historie je v Git commitech a changelogu, nikoli ve více aktivních JS/CSS souborech. Při další verzi musí být všechna čtyři jména sjednocena s novým číslem a odkazy v PHP šablonách, controlleru a Dashboard widgetu aktualizovány.

## Automatická kontrola a archivace

`sudo sh install.sh` a `sh build-release.sh` nyní **automaticky uklidí známé staré verze**, které po rozbalení nového ZIPu mohou zůstat ve vývojovém adresáři. Před nasazením:

1. Ověří, že existují všechny **čtyři aktuální soubory**.
2. V prvním průchodu ověří všechna CSS/JS. Odmítne neznámé soubory, neplatná čísla verzí a symbolické odkazy. Do tohoto okamžiku nic nepřesouvá.
3. Pouze historické soubory čtyř známých rodin přesune z `src/` do časově označené zálohy `.hc-asset-archives/<datum>/css/` nebo `js/`.
4. Zkontroluje výsledný čistý zdrojový adresář, izolovanou instalaci a veřejné i runtime archivy.

**Žádný historický CSS/JS soubor se nemaže.** Složka se zálohami je ignorována Gitem a není přibalená v ZIP/TAR.GZ. Uložené lístečky, konfiguraci a databázi čištění vůbec neotevírá.

Pro ruční kontrolu je k dispozici:

```sh
python3 scripts/verify-versioned-assets.py --root .
```

Pro cílený bezpečný úklid, i bez instalace, lze spustit:

```sh
sh scripts/archive-versioned-assets.sh .
# Případně stejný postup přes kontrolní Python skript:
python3 scripts/verify-versioned-assets.py --root . --prune
```

Oba postupy staré soubory **archivují**, neodstraňují. Po tomto úklidu GitHub Desktop ukáže odstranění historických JS/CSS z pracovního stromu. Změny je třeba zahrnout do commitu; **nahrání nových souborů na GitHub samo staré nesmaže**. Historické soubory lze obnovit z `.hc-asset-archives/` či historie Gitu.

Tento nástroj je určen pro **vývojový checkout**, nikoli ruční použití uvnitř běžící instalace `custom_apps`. Běžní uživatelé aktualizují aplikaci podepsaným balíčkem přes Nextcloud App Store; `sudo sh install.sh` je výhradně pro vývojáře s podporovaným Docker prostředím.

## Kontroly před vydáním

Ověřit: jeden aktuální CSS, právě tři aktuální JS, odkazy ze šablon a Dashboardu na stejnou verzi, čistý GitHub zdrojový ZIP, runtime ZIP i TAR.GZ bez historických souborů, správnou instalaci v izolovaném Nextcloudu. Případné staré soubory v již existujícím GitHub repozitáři vyčistit samostatným commitem; ZIP je sám na serveru nesmaže.
