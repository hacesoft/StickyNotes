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
- **Nextcloud unified search (2.0.35):** Find owned or permitted shared notes in the Nextcloud-wide search and open a note directly. [Details](docs/en/GLOBAL_SEARCH.md).
- **Languages:** 11 supported interface languages; English fallback.

## Concurrent edit protection (2.0.34)

The server checks note revisions to prevent stale editors from overwriting newer shared changes. Unsaved drafts remain open after conflicts. [Details](docs/en/CONCURRENT_EDITS.md).

## Application layout

The header displays the approved app icon, name and **actually installed version**. **New sticky note** is at the top of the left sidebar. Categories are grouped in a collapsible **Categories** section; its heading toggles the list. Selecting **All categories** clears the category filter. Status filters and each user's pagination setting remain separate.

On desktop, the sidebar can be collapsed or expanded using its edge tab; while expanded it scrolls vertically. Its state is saved separately for each Nextcloud user. On touch phones/tablets the sidebar opens as an overlay drawer. The layout changes do not modify saved notes, sharing or preferences.

## Screenshots

Screenshots are hosted separately on GitHub; **they are not bundled with the Nextcloud installation or the development project ZIP**.

![Sticky Notes overview](https://raw.githubusercontent.com/hacesoft/nextcloud-stickynotes/main/screenshot/01_1.png)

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

## Current release notes (2.0.44)

Wider cards keep all actions in one row without scrolling. Only the toolbar background is translucent. Icons remain fully opaque on completed notes. Select the owner label on another user’s note to see your permissions. Only the owner can move a note to trash, even after completion. Assignment does not change ownership.

New sticky note comes first in the sidebar. **Tools** below Filters separates bulk moves, JSON import and JSON export. Export is restricted to your own notes in the current view outside trash. Sharing or assignment alone does not grant export access. Import creates private copies in the signed-in account.

Fixed HTTP 500 when moving notes, updating content or saving formatting. The next revision is bound as an integer while checking the previous revision. No schema changes.

Use × to save changes across tabs. Clicking outside or pressing Escape leaves settings open. Sections are saved sequentially. On failure the dialog keeps pending edits and previously saved sections remain in effect. Enabling automatic deletion still requires administrator confirmation.

**All active notes** includes unfinished owned, shared and assigned notes. Enable **Show counts in the menu** under Application layout per account, off by default. Category counts reflect the current filter and filter counts reflect the current category. All active notes resets the category. Counts cover all pages before text search.

**Copies and templates.** On your own card use ⧉ to duplicate or save as a template. A duplicate opens as a draft and is created when saved. Under Filters open **Templates** and select ＋. Drafts preserve content, formatting, color, available category, type and priority. They start without a due date, recurrence, completion, assignments, history or shares. Templates are private. Restoring a trashed template returns it to Templates.

**Recurring tasks.** Choose a daily, weekly, monthly or yearly task under **Type** and enter its due date. Selecting 🔁 keeps the same task active and advances it to the next future occurrence, skipping missed dates. Each completion does not create a separate record. The schedule uses the browser time zone and local time when the date was set. Short months use their final day and the original day returns when possible. Switch to a regular task to stop repeating.

**Bulk actions.** Under Tools → Bulk actions select 1 to 100 of your own items across pages in the current view. Available actions depend on the folder and include archive, trash and restore. A single revision conflict cancels the entire move.

**JSON transfer.** Choose **Export JSON** under Tools. The file contains readable text and formatting, so store it privately. **Import JSON** accepts `hc_stickynotes/1` files up to 5 MiB and 100 items. Each import creates new private copies, including priority, due date, recurrence, completion, archived state and templates. Categories require a unique match by name. Trash, account identities, sharing, assignments and history are excluded. Invalid batches are rejected as a whole.

**Version history 🕘** is available on your own regular and completed notes. Select a previous version by number, change time and the account that made the change. The preview shows plain text. Confirmation restores the title, content and formatting. Current recipients can see the restored content. Sharing, category, due date and completion stay unchanged. Restore the previous snapshot to undo this action.

Each note retains up to 20 previous content versions starting with the first edit after the upgrade. State changes, moves and unchanged saves do not create snapshots, so revision numbers can have gaps. Return a note from trash or archive before viewing history.

**Settings → Access and visibility → Trash.** Automatic deletion is off by default. An administrator can confirm 30, 60 or 90 days for all users. Retention starts when the note enters trash or when the policy is enabled or changed, whichever is later. An hourly Nextcloud job permanently removes up to 50 expired notes per run, including history, formatting, shares and assignments. Turning it off stops future scheduled cleanup. Purged notes can only be recovered from a backup.

**Archive and trash.** Owners can archive (📦) or trash (🗑) a note. Both folders appear under Filters with read-only plain-text previews. Moving a note hides it from recipients, Dashboard, unified search and future reminders. Local search still works in each folder.

Use ↩ to restore the previous location. Notes trashed from the archive return there first. Returning to the board restores access according to retained shares and assignments, with formatting and due dates intact. Completed tasks return to **Done**. Automatic cleanup is off by default. Notes deleted before the upgrade cannot be recovered through this feature.

The left sidebar is collapsible on desktop and a drawer on touch devices. The administrator-only **Access and visibility** tab controls settings visibility and the independent Sticky Notes About policy (`core_about_visibility`); Core 0.20.9+ renders the full or restricted About card inside Application settings.

Frontend files have stable filenames (`style.css`, `app.js`, `dashboard.js`, `hc-core-guard.js`). Native Nextcloud migrations provision the application schema. On touch devices, swiping the note surface scrolls the board vertically; **⠿** changes note order only in Manual order mode. See the [complete changelog](CHANGELOG.md) for historical changes.

Edit, share and pin come first, with archive and trash last. The editor shows when the note was created.
