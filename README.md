# Hacesoft Sticky Notes – Notes and tasks for Nextcloud

**English** · [Česky](README_CZ.md)

**Sticky Notes (Žluté lístečky)** helps you keep colorful notes and simple tasks inside your Nextcloud. Organize notes by category, share them with people or groups, assign tasks and see selected notes on your Dashboard.

**Access and visibility:** the administrator-only penultimate Settings tab controls Widget, Layout, Notifications (Nextcloud/ntfy independently) and app-specific About restriction via Core 0.20.9. Personal preferences and delivery remain unchanged. See [Settings](docs/en/SETTINGS.md).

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

Screenshots are hosted separately on GitHub; **they are not bundled with the Nextcloud installation or the development project ZIP**.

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

**Stable frontend files:** [Frontend assets and removal of obsolete versions](docs/en/FRONTEND_ASSETS.md).

## Project

[Nextcloud App Store](https://apps.nextcloud.com/apps/hc_stickynotes) · [Changelog](CHANGELOG.md) · [Report an issue](https://github.com/hacesoft/StickyNotes/issues) · [License (AGPL-3.0-or-later)](LICENSE)

## Current release notes (2.0.33)

The left sidebar is collapsible on desktop and a drawer on touch devices. The administrator-only **Access and visibility** tab controls settings visibility and the independent Sticky Notes About policy (`core_about_visibility`); Core 0.20.9+ renders the full or restricted About card inside Application settings.

Frontend files have stable filenames (`style.css`, `app.js`, `dashboard.js`, `hc-core-guard.js`). Native Nextcloud migrations provision the application schema. On touch devices, swiping the note surface scrolls the board vertically; **⠿** changes note order only in Manual order mode. See the [complete changelog](CHANGELOG.md) for historical changes.
