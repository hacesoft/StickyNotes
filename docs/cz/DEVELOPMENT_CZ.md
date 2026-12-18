[🇨🇿 **Česky**](DEVELOPMENT_CZ.md) | [🇬🇧 English](../en/DEVELOPMENT.md)

# Vývojáři a sestavení vydání

Repozitář obsahuje úplné zdrojové kódy aplikace, ale **není sám o sobě oficiálním podepsaným instalačním balíčkem Nextcloud App Store**.

| Soubor / adresář | Účel |
| --- | --- |
| `src/` | Zdrojový kód instalovaný do `custom_apps/hc_stickynotes/` vhodným nástrojem |
| `docs/` | Veřejné návody CZ/EN |
| `install.sh`, `uninstall.sh` | Vývojářské skripty pro Docker a obnovení / odstranění aplikace |
| `scripts/` | Pomocné soubory potřebné pro tyto skripty |
| `build-release.sh` | Sestaví nepodepsané archivy a zkontroluje jejich obsah; nejde o schválení ani podpis |
| `release/` | Lokální vygenerované archivy, ignorované Gitem |

**Předání vývojových zdrojů:** Předává se právě jeden úplný, dosud neověřený projektový archiv `hc_stickynotes-2.0.44-RAW-SOURCE.zip` s jediným kořenovým adresářem. App ID a verze v `src/appinfo/info.xml` musejí souhlasit. RAW je **pouze vývojový vstup**, nikoli soubor pro GitHub. Pro lokální kontrolní sestavení lze spustit `sh build-release.sh`. V ignorovaném adresáři `release/` vytvoří nepodepsané archivy včetně lokální projekce `-full-source.zip`. **Ta není schválena k přímému zveřejnění**; veřejný `-full-source.zip` smí vzniknout až v samostatně ověřeném vydávacím procesu. Screenshoty zůstávají na GitHubu a do archivů se nepřibalují.

**Oddělení vydání:** Lokální archivy nejsou podepsaným ani ověřeným veřejným vydáním. Správce před zveřejněním ověří přesný obsah, podepíše výsledný instalační archiv a zveřejní pouze schválený export. Privátní klíče, certifikáty, diagnostické logy, interní auditní dokumenty ani generované sestavovací adresáře nepatří do veřejného repozitáře. Jakákoli změna podepsaného instalačního balíčku ruší jeho integritu.

**Vývojářské Docker nasazení:** Jen v kompatibilním prostředí a se zálohou lze spustit `sudo sh install.sh`. Jde o privilegovaný vývojářský instalační skript, nikoli o běžný postup pro uživatele. Viz [instalace](INSTALL_CZ.md) a [obnova](OPRAVA_INSTALACE.md). Soukromá vydávací evidence a diagnostika se uchovávají mimo veřejné zdrojové soubory.

[Oficiální návod Nextcloud App Store pro vývojáře](https://nextcloudappstore.readthedocs.io/en/latest/developer.html) · [Hlavní README](../../README_CZ.md)

## Stálé názvy CSS/JS / Stable frontend filenames

[Správa JS/CSS souborů](SPRAVA_FRONTEND_ASSETU_CZ.md) – od verze 2.0.31 mají soubory neměnná jména, při aktualizaci se pouze přepíše obsah; historické soubory se bezpečně archivují a odstraní z Git repozitáře.

Nový odkaz na `screenshot/01_1.png` je ve zdrojích; jeho existenci, integritu a případný nově schválený hash musí nezávisle ověřit Publisher.
