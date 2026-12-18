[🇨🇿 Česky](../cz/OPRAVA_INSTALACE.md) | [🇬🇧 **English**](INSTALLER_RECOVERY.md)

# Sticky Notes: repeatable NC35 installation

> **Developer-only Docker deployment:** this is not an App Store install/repair procedure. For ordinary installations use Nextcloud → Apps.


Extract the complete source package into the corresponding NAS directory, then run:

```sh
sudo sh install.sh
```

The installer checks the required database structure on every run. **The `install.sh` script does not create tables directly**: native Nextcloud migrations handle safe additive schema changes. The script does not transfer rows between tables, call `migrations:migrate` or global `occ upgrade`, or delete user records. Sticky Notes uses `hc_stickynotes_*` tables. The installer may check whether old `stickynotes_*` tables exist; it never reads or copies their rows. If a target table is missing for an existing installation or its old counterpart exists, installation stops before code replacement; restore the target table from a database backup. Nextcloud prepends its configured table prefix (often `oc_`) to the app table names; the actual prefix depends on the installation.

**Interrupted installation:** On failure the script restores the previous runtime code, enabled state and stored app version, plus the cron copy when its app mount is separate. The code backup remains under `<datadirectory>/hc-core-deployment-backups/`. Additive schema changes are not reversed and existing rows remain intact. The full log is printed and the command fails. Fix the cause, then run `sudo sh install.sh` again.

Retain your database backup when deploying to live data. Browser behavior, permissions and background jobs still require qualification on the NAS.

## Required placement of working files

`custom_apps` is exclusively for live application directories named exactly after their App IDs. Before its first `occ` call, the installer uses `scripts/custom-apps-safety.sh` to move leftover copies of our applications with a duplicate `appinfo/info.xml` to `<datadirectory>/hc-core-deployment-backups/custom-apps-quarantine/`; it does not delete them. Incoming code is checked in `/tmp`, and the installer's private working directories are cleaned up on failure. Backups remain outside `custom_apps`. The same rule applies to a separate cron application mount.


### Nextcloud-native migrations since 2.0.27

The four `hc_stickynotes_*` tables are now provisioned by `lib/Migration/Version2000Date20261202000000.php` on ordinary App Store/OCC install and upgrades. A registered `install` and `post-migration` `VerifySchema` repair step verifies every table, column, index and primary key. The developer `install.sh` delegates schema creation to OCC; the standalone `scripts/ensure-schema.php` is an older maintenance tool, **not** required for standard installation. Missing or incomplete previously used tables are reported, not silently replaced or dropped. Create a verified database backup before upgrading.

### Developer installation on Nextcloud 35 (2.0.44)

`sudo sh install.sh` uses `occ app:enable` to run versioned migrations and registered repair steps. If an app-specific upgrade remains pending, it uses the public `IAppManager::upgradeApp` API. The installer does **not** call `occ migrations:migrate`, which may be absent from an installation. After the operation it checks the registered app version and independently verifies five tables, all required columns, primary keys and indexes **without writing to the database**. A failed operation restores application code and the previously recorded app version. A successful native migration may remain in the database even after code rollback, so keep a tested DB backup and investigate rather than assuming a database rollback.


After backup and upgrade verify the fifth table `hc_stickynotes_history`, unique index `hc_sn_hist_rev` and registration of `TrashCleanupJob`. Test editing from a second account and restoring as the owner. Check background jobs and backups before enabling cleanup.
