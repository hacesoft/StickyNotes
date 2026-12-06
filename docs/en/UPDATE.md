[🇨🇿 Česky](../cz/UPDATE_CZ.md) | [🇬🇧 **English**](UPDATE.md)

# Updating Sticky Notes – version 2.0.33

**Recommended (App Store):** Back up the Nextcloud database and application data. Confirm that Hacesoft Shared App Core 0.20.9+ is enabled; then use **Nextcloud → Apps → Updates** for the officially signed release. Do not replace a managed App Store installation with files from a GitHub source ZIP.

**Developers only (custom Docker deployment):** If you intentionally maintain the Docker deployment described in the [developer installation guide](INSTALL.md), take a consistent database/runtime backup and run `sudo sh install.sh` from the extracted developer source folder outside `custom_apps/`. The script preserves legacy table rows but does not migrate them. See [recovery](INSTALLER_RECOVERY.md) in case of interruption. This path is not a generic Nextcloud update mechanism.


Since 2.0.27 the application uses native Nextcloud migrations (`lib/Migration/`) with schema verification. Use the supported App Store or app-specific upgrade flow. If an upgrade fails, review the Nextcloud log and the [schema/recovery guide](INSTALLER_RECOVERY.md); check `occ list` for the diagnostic commands available in your Nextcloud installation. Do **not** assume that a `migrations:migrate` command exists, and never delete existing tables as an upgrade workaround.
