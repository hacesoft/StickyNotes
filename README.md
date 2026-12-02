# Hacesoft Sticky Notes – Notes and tasks for Nextcloud

**English** · [Česky](README_CZ.md)

**Sticky Notes (Žluté lístečky)** helps you keep colorful notes and simple tasks inside your Nextcloud. Organize notes by category, share them with people or groups, assign tasks and see selected notes on your Dashboard.

**Access and visibility (2.0.26):** the administrator-only penultimate Settings tab controls Widget, Layout, Notifications (Nextcloud/ntfy independently) and app-specific About restriction via Core 0.20.9. Personal preferences and delivery remain unchanged. See [Settings](docs/en/SETTINGS.md).

## Features

- **Notes and tasks:** rich-text notes, priority, deadlines, pinning and completion status.
- **Categories and appearance:** personal and shared category management, colors and note styles.
- **Sharing and assignments:** access for Nextcloud users and groups, with available view/edit permissions.
- **Reminders:** configurable Nextcloud notifications and optional ntfy notifications.
- **Dashboard:** notes visible directly in Nextcloud Dashboard; widget grid dimensions are administrator-managed while personal display preferences remain per-user.
- **Everyday use:** search, filtering, sorting, manual order and a responsive layout for phones and desktops.
- **Languages:** 11 supported interface languages; English fallback.

## Application layout

The header displays the approved app icon, name and **actually installed version**. **New sticky note** is at the top of the left sidebar. Categories are grouped in a collapsible **Categories** section; its heading toggles the list. Selecting **All categories** clears the category filter. Status filters and each user's pagination setting remain separate.

On desktop, the sidebar can be collapsed or expanded using its edge tab; while expanded it scrolls vertically. Its state is saved separately for each Nextcloud user. On touch phones/tablets the sidebar opens as an overlay drawer. The layout changes do not modify saved notes, sharing or preferences.

## Screenshots

Screenshots are hosted separately on GitHub; **they are not bundled with the application or Publisher source ZIP**.

![Sticky Notes overview](https://raw.githubusercontent.com/hacesoft/nextcloud-stickynotes/main/screenshot/01.png)

![Mobile workspace](https://raw.githubusercontent.com/hacesoft/nextcloud-stickynotes/main/screenshot/02.png)

![Note and task editor](https://raw.githubusercontent.com/hacesoft/nextcloud-stickynotes/main/screenshot/03.png)

## Getting started

Install the **official signed release** from [Nextcloud App Store](https://apps.nextcloud.com/apps/hc_stickynotes) using **Nextcloud → Apps**. Requires **Nextcloud 35**, **PHP 8.3+**, and the separately installed **[Hacesoft Shared App Core](https://github.com/hacesoft/core) 0.20.9+**.

The repository contains source code. Its `sudo sh install.sh` is intended **only for developers and maintainers of a compatible Docker deployment**, not for ordinary installation. See the [installation guide](docs/en/INSTALL.md).

## Documentation

- [Getting started and working with notes](docs/en/USER_GUIDE.md) · [Editor](docs/en/EDITOR.md)
- [Categories and appearance](docs/en/CATEGORIES.md) · [Sharing and assignments](docs/en/SHARING.md)
- [Dashboard widget](docs/en/DASHBOARD.md) · [Settings](docs/en/SETTINGS.md)
- [Notifications and reminders](docs/en/NOTIFICATIONS.md) · [Mobile layout](docs/en/MOBILE_LAYOUT.md)
- [Installation](docs/en/INSTALL.md) · [Updating](docs/en/UPDATE.md)
- [All documentation](docs/en/README.md) · [Developer documentation](docs/en/DEVELOPMENT.md)

**Versioned frontend files:** [Frontend assets and removal of obsolete versions](docs/en/FRONTEND_ASSETS.md).

## Project

[Nextcloud App Store](https://apps.nextcloud.com/apps/hc_stickynotes) · [Changelog](CHANGELOG.md) · [Report an issue](https://github.com/hacesoft/StickyNotes/issues) · [License (AGPL-3.0-or-later)](LICENSE)

The sidebar groups **Categories** and **Filters** as independently collapsible sections; New sticky note fits the left panel. Desktop offers a collapsible and vertically scrollable sidebar with a saved per-user state; touch devices use a slide-out drawer.


### Layout and About (2.0.21)

On desktop, the sidebar can be collapsed using the small tab at its edge and reopened any time. This preference is saved per Nextcloud user. On phone/tablet the menu remains a slide-out drawer. **New sticky note** always fits the available sidebar width. In Application settings, the **About** tab uses Shared App Core to render the full or restricted card; Core alone controls visibility and publisher/testing credits.

### About access and artwork (2.0.22)

The About card is available **only through Application settings → About**, for both administrators and other users. Shared App Core renders the full or restricted card based on this application’s independent About policy. The redundant standalone About item in the sidebar is no longer present. Shared Core logos keep their own compact dimensions rather than inheriting global note-image rules.

- **Desktop 2.0.23:** Total, Active and Completed counters sit at the right of the app title in the same header row; the installed version stays below the name. Mobile and tablet layout is unchanged.


Since 2.0.27, initial database tables are provisioned automatically by native Nextcloud migrations (App Store/OCC), with non-destructive verification. Version 2.0.28 fixes the developer installer for NC35 instances without the optional `migrations:migrate` OCC command. 

**Developer installer 2.0.30:** When a new checkout is overlaid on older files, `install.sh` safely archives historic versioned CSS/JS files outside `src/` in `.hc-asset-archives/`, never silently deleting them. See [frontend asset lifecycle](docs/en/FRONTEND_ASSETS.md).
