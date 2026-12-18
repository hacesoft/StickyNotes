# Sticky Notes – Documentation

**English** · [Česky](../cz/README_CZ.md) · [Project overview](../../README.md)

Welcome to the documentation of **Hacesoft Sticky Notes** for Nextcloud. Start with the [user guide](USER_GUIDE.md), or open a topic below.

## Using the application

- [User guide: notes, tasks, search and filters](USER_GUIDE.md)
- [Rich-text editor](EDITOR.md) · [Categories and note appearance](CATEGORIES.md)
- [Sharing, permissions and assignments](SHARING.md)
- [Dashboard widget](DASHBOARD.md) · [Mobile layout](MOBILE_LAYOUT.md)
- [Notifications and reminders](NOTIFICATIONS.md) · [Application settings](SETTINGS.md)

## Installation and maintenance

- [Install from Nextcloud App Store](INSTALL.md) · [Updates and backups](UPDATE.md)
- [Developer-only Docker deployment](DEVELOPMENT.md)
- [Developer-only installation recovery](INSTALLER_RECOVERY.md)

**Requirements:** Nextcloud 35, PHP 8.3+, and enabled [Hacesoft Shared App Core 0.20.9+](https://github.com/hacesoft/core). The signed App Store release is the supported installation path; GitHub source archives and `install.sh` are for developers only.

## Images and releases

The README and App Store metadata reference three **external** screenshot URLs under `hacesoft/nextcloud-stickynotes`. They are not bundled in the source or runtime ZIP/TAR.GZ archives. These URLs should be verified before an App Store metadata update; no image files are added to the release archives. The app icon `src/img/app.svg` is a mandatory runtime asset and remains included.

- [Nextcloud unified search](GLOBAL_SEARCH.md)
