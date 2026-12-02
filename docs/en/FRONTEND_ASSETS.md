# Frontend CSS and JavaScript release assets

The installed app version in `src/appinfo/info.xml` is the single source of truth.

## Exactly four current files

For **2.0.30**, the project and runtime shall contain only:

- `src/css/style-2.0.30.css`
- `src/js/app-2.0.30.js`
- `src/js/dashboard-2.0.30.js`
- `src/js/hc-core-guard-2.0.30.js`

Do **not** keep old versions in `src/css/` or `src/js/`. Historical versions belong in Git history and changelogs, not alongside active assets. When changing the app version, rename all four files and update PHP template, controller and Dashboard references.

`sudo sh install.sh` and `sh build-release.sh` now automatically **archive recognized older version-named frontend assets** before validating the source. This fixes development Git checkouts where a new ZIP has been overlaid on older files. The process first confirms all four current files exist and checks that every other CSS/JS filename belongs to one of the known families with a valid numeric version. Unknown filenames, invalid versions and symlinks are rejected **before** anything is moved.

Only confirmed obsolete family files are moved (never deleted) into `.hc-asset-archives/<UTC timestamp>/css/` or `js/`, outside `src/`. This archive folder is ignored by Git and excluded from public/source and runtime packages. No note data, database tables, configuration or screenshots are touched. The staged/deployed runtime is still verified to contain only one CSS and three JS assets.

For a manual non-destructive cleanup in a **development checkout**, either command is supported:

```sh
sh scripts/archive-versioned-assets.sh .
# Or use the Python verifier with --prune (now archival, not deletion):
python3 scripts/verify-versioned-assets.py --root . --prune
python3 scripts/verify-versioned-assets.py --root .
```

After the move, ensure the Git commit includes deletions of old tracked files (in GitHub Desktop: *Deleted*). Merely uploading new files to GitHub does not remove previously tracked versions. Old content remains recoverable from the private archive or Git history.

Do not run the cleanup tool against a live `custom_apps` installation. End users should install the signed release through Nextcloud Apps; `sudo sh install.sh` is intended only for developers using the supported Docker environment.

Before release, verify one current CSS, three current JS files, matching references, clean source/runtime ZIP and TAR.GZ, and an isolated Nextcloud installation. Historical files already in GitHub must be removed through a separate commit; an archive alone does not delete remote repository files.
