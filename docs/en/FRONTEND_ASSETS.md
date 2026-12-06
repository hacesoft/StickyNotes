# Frontend CSS and JavaScript – HaCeSOFT permanent filename standard

**Since Sticky Notes 2.0.31**, the version belongs in `src/appinfo/info.xml`, the documentation and release archive filenames, **not in CSS/JS filenames**.

## Exactly four fixed-name files

- `src/css/style.css`
- `src/js/app.js`
- `src/js/dashboard.js`
- `src/js/hc-core-guard.js`

Future releases replace the contents rather than renaming these files.

## Cache invalidation

Nextcloud loads `style.css`, `dashboard.js` and `hc-core-guard.js` using native `Util::addStyle()` and `Util::addScript()`, with its own app asset cache invalidation. The Core Guard loads the main `app.js` dynamically only after verifying the Shared App Core dependency, and retains an explicit **`?v=<installed app version>`** query parameter.

## Safe one-time legacy cleanup

The developer installer (`sudo sh install.sh`) and release builder (`sh build-release.sh`) validate the four stable files and the active PHP references **before** archiving older known version-named frontend assets. Only `style-<version>.css`, `app-<version>.js`, `dashboard-<version>.js` and `hc-core-guard-<version>.js` are eligible. They are moved, never deleted, into `.hc-asset-archives/<timestamp>/` outside `src/` (ignored by Git). Unknown assets, invalid version suffixes, symlinks or stale PHP references block the operation. Database, user notes, configuration, sharing and Core are never touched by cleanup.

In a development checkout:

```sh
python3 scripts/verify-versioned-assets.py --root .
sh scripts/archive-versioned-assets.sh .
python3 scripts/verify-versioned-assets.py --root .
# Or archive and verify in one call:
python3 scripts/verify-versioned-assets.py --root . --prune
```

On GitHub Desktop, stage deletions of the old tracked CSS/JS files and additions of the four stable filenames in the same commit. Uploading a new ZIP does **not** remove old files tracked by the repository. Do not run these helpers against a live `custom_apps` tree; use the signed Nextcloud Apps update mechanism for end users.

The development RAW archive and subsequent source/runtime release exports must retain the four fixed-name assets, working PHP references and the original SVG icon. Screenshot images remain externally hosted. No release step should reintroduce version-suffixed CSS/JS names.
