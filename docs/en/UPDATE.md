[🇨🇿 Česky](../cz/UPDATE_CZ.md) | [🇬🇧 **English**](UPDATE.md)

# Updating Sticky Notes – version 2.0.44

**Recommended (App Store):** Back up the Nextcloud database and application data. Confirm that Hacesoft Shared App Core 0.20.9+ is enabled; then use **Nextcloud → Apps → Updates** for the officially signed release. Do not replace a managed App Store installation with files from a GitHub source ZIP.

**Developers only (custom Docker deployment):** If you intentionally maintain the Docker deployment described in the [developer installation guide](INSTALL.md), take a consistent database/runtime backup and run `sudo sh install.sh` from the extracted developer source folder outside `custom_apps/`. The script preserves legacy table rows but does not migrate them. See [recovery](INSTALLER_RECOVERY.md) in case of interruption. This path is not a generic Nextcloud update mechanism.


Since 2.0.27 the application uses native Nextcloud migrations (`lib/Migration/`) with schema verification. Use the supported App Store or app-specific upgrade flow. If an upgrade fails, review the Nextcloud log and the [schema/recovery guide](INSTALLER_RECOVERY.md); check `occ list` for the diagnostic commands available in your Nextcloud installation. Do **not** assume that a `migrations:migrate` command exists, and never delete existing tables as an upgrade workaround.


## 2.0.39

Fix for step 15/19 on Nextcloud 35. Migration 2000Date20261216140000 now defaults the required `repeat_rule` column to `none`. Existing tasks remain non-recurring. After a failed 2.0.38 installation use the complete new package without uninstalling or editing the database.

## 2.0.38

After backup and upgrade verify disabled recurrence on existing notes. Check editor time, template creation, trash restore and an export/import round trip with test data. Use a consistent backup for rollback. Older versions do not recognize template states 4 and 5 or recurrence.

## 2.0.37

After backup and upgrade verify the fifth table `hc_stickynotes_history`, unique index `hc_sn_hist_rev` and registration of `TrashCleanupJob`. Test editing from a second account and restoring as the owner. Check background jobs and backups before enabling cleanup.

**Version history 🕘** is available on your own regular and completed notes. Select a previous version by number, change time and the account that made the change. The preview shows plain text. Confirmation restores the title, content and formatting. Current recipients can see the restored content. Sharing, category, due date and completion stay unchanged. Restore the previous snapshot to undo this action.

Each note retains up to 20 previous content versions starting with the first edit after the upgrade. State changes, moves and unchanged saves do not create snapshots, so revision numbers can have gaps. Return a note from trash or archive before viewing history.

**Settings → Access and visibility → Trash.** Automatic deletion is off by default. An administrator can confirm 30, 60 or 90 days for all users. Retention starts when the note enters trash or when the policy is enabled or changed, whichever is later. An hourly Nextcloud job permanently removes up to 50 expired notes per run, including history, formatting, shares and assignments. Turning it off stops future scheduled cleanup. Purged notes can only be recovered from a backup.

## 2.0.36

A native migration adds `storage_state` with default 0 to notes. Test a shared completed task with two accounts through archive, trash and both restores. Older code ignores this state and may expose hidden notes. Roll back using a consistent backup.
