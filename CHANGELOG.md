# Changelog

## 2.0.44 — 2026-12-18

Edit, share and pin come first, with archive and trash last. The editor shows when the note was created.

## 2.0.43 — 2026-12-18

Wider cards keep all actions in one row without scrolling. Only the toolbar background is translucent. Icons remain fully opaque on completed notes.

## 2.0.42 — 2026-12-18

Actions stay in one translucent row at the bottom of each card. Scroll horizontally when space is limited. Select the owner label on another user’s note to see your permissions. Only the owner can move a note to trash, even after completion. Assignment does not change ownership.

## 2.0.41 — 2026-12-17

New sticky note comes first in the sidebar. **Tools** below Filters separates bulk moves, JSON import and JSON export. Export is restricted to your own notes in the current view outside trash. Sharing or assignment alone does not grant export access. Import creates private copies in the signed-in account.

## 2.0.40 — 2026-12-17

Fixed HTTP 500 when moving notes, updating content or saving formatting. The next revision is bound as an integer while checking the previous revision. No schema changes.

Use × to save changes across tabs. Clicking outside or pressing Escape leaves settings open. Sections are saved sequentially. On failure the dialog keeps pending edits and previously saved sections remain in effect. Enabling automatic deletion still requires administrator confirmation.

**All active notes** includes unfinished owned, shared and assigned notes. Enable **Show counts in the menu** under Application layout per account, off by default. Category counts reflect the current filter and filter counts reflect the current category. All active notes resets the category. Counts cover all pages before text search.

## 2.0.39 — 2026-12-16

Fix for step 15/19 on Nextcloud 35. Migration 2000Date20261216140000 now defaults the required `repeat_rule` column to `none`. Existing tasks remain non-recurring. After a failed 2.0.38 installation use the complete new package without uninstalling or editing the database.

## 2.0.38 — 2026-12-16

Added private duplicates and templates, four calendar intervals, revision-checked bulk moves and JSON transfer. Fixed the time shift when opening the editor. Native migration adds `repeat_rule`.

## 2.0.37 — 2026-12-16

**Version history 🕘** is available on your own regular and completed notes. Select a previous version by number, change time and the account that made the change. The preview shows plain text. Confirmation restores the title, content and formatting. Current recipients can see the restored content. Sharing, category, due date and completion stay unchanged. Restore the previous snapshot to undo this action.

Each note retains up to 20 previous content versions starting with the first edit after the upgrade. State changes, moves and unchanged saves do not create snapshots, so revision numbers can have gaps. Return a note from trash or archive before viewing history.

**Settings → Access and visibility → Trash.** Automatic deletion is off by default. An administrator can confirm 30, 60 or 90 days for all users. Retention starts when the note enters trash or when the policy is enabled or changed, whichever is later. An hourly Nextcloud job permanently removes up to 50 expired notes per run, including history, formatting, shares and assignments. Turning it off stops future scheduled cleanup. Purged notes can only be recovered from a backup.

## 2.0.36 — 2026-12-16

**Archive and trash.** Owners can archive (📦) or trash (🗑) a note. Both folders appear under Filters with read-only plain-text previews. Moving a note hides it from recipients, Dashboard, unified search and future reminders. Local search still works in each folder.

Use ↩ to restore the previous location. Notes trashed from the archive return there first. Returning to the board restores access according to retained shares and assignments, with formatting and due dates intact. Completed tasks return to **Done**. Trash is never emptied automatically. Notes deleted before the upgrade cannot be recovered through this feature.

## 2.0.35 — 2026-12-16

- Registered a Nextcloud 35 unified search provider for note titles and plain-text content, paginated results, and deep links to individual notes.
- Search applies owner, direct/group assignment and user/group sharing ACL in the server-side database query, using the current user's Nextcloud-provided identity. No external indexing or search service is used.
- Preserved the existing `?note=ID` deep link, mobile scrolling, 2.0.34 revision checks, native migrations, private settings and stable CSS/JS assets.
- Added isolated regression checks and CZ/EN instructions. No new database migration or translation keys are needed.

## 2.0.34 — 2026-12-16

- First incremental enhancement inspired by Quick notes: revision-based protection against concurrent shared-note overwrites (monotonic revision, atomic compare-and-swap and HTTP 409). Unsaved drafts stay in the open editor on conflicts.
- Plain text and formatted HTML are saved in one server operation. The legacy standalone editor endpoint also requires a revision. Completing and deleting a note checks its revision. Existing permissions and notifications remain unchanged.
- Added a native additive migration for the `revision` column, default 1, without modifying applied migrations or deleting data.
- Updated the first external screenshot link from 01.png to 01_1.png; 02.png and 03.png unchanged and no screenshots bundled.
- Three new messages translated into all 11 languages; CZ/EN docs added. Stable CSS/JS asset names retained.

## 2.0.33 — 2026-12-06

- Fixed **vertical scrolling of the entire sticky note board on touch phones and tablets**. Version 2.0.32 addressed note reordering, not the inability to reach the notes below the first visible card.
- Restored a bounded flex height chain between Core layout, workspace, content and the single board scroll area (`min-height:0`, `overflow-y:auto`, `touch-action:pan-y`). The category/filter drawer keeps its independent overlay scrolling.
- Swipe anywhere on note paper outside the ⠿ reorder grip to scroll normally. Desktop layout, notes, data, permissions, Core and the 11 language catalogs remain unchanged. Stable CSS/JS names are retained.

## 2.0.32 — 2026-12-05

- Fixed manual sticky-note reordering on touch phones and tablets. Native desktop HTML drag-and-drop is complemented with a visible ⠿ touch grip in the note heading, shown only in Manual order on a touch layout.
- Touch reordering persists through the same `noteOrder` setting and `/api/layout` as the desktop. It keeps pinned notes in their group, auto-scrolls near viewport edges, and restores previous order if saving fails.
- Vertical scrolling outside the grip, note actions, sharing, contents, desktop drag and drop, database, permissions, Core and migrations are unchanged.
- Stable CSS/JS filenames remain in use. The grip accessibility label is localized for all 11 supported languages.


## 2.0.31 — 2026-12-03

- Adopted the HaCeSOFT permanent frontend filename standard: `style.css`, `app.js`, `dashboard.js`, and `hc-core-guard.js` stay unchanged between releases. Updated PHP templates, page controller, Dashboard widget, developer installer, and release scripts together.
- Native Nextcloud asset loading supplies caching for CSS, Dashboard JS and the Core Guard. Dynamic loading of `app.js` retains the explicit `?v=<installed app version>` query in Core Guard; no new cache workaround was introduced.
- Developer installer and release builder now archive **only recognized historical version-suffixed CSS/JS files** outside `src/`, after verifying the four stable files and active PHP references. Unknown files or symlinks block deployment. Source, staged installation, GitHub ZIP and unsigned runtime ZIP/TAR.GZ must each contain exactly the four fixed-name assets.
- Existing notes, categories, sharing, database schema/migrations, security policy, Core integration and all 11 translations are unchanged. Screenshot binaries stay external to every archive and the original SVG icon is preserved.
- Updated Czech/English developer documentation and frontend asset migration guide. For GitHub checkouts, stage deletion of obsolete tracked versioned files in the release commit.


## 2.0.30 — 2026-12-02

- Fixed the developer installer rejecting overlaid development checkouts containing historical CSS/JS filenames during step 05/19. A two-pass safety check now archives only recognized obsolete versioned frontend assets into `.hc-asset-archives/` outside `src/` before deployment, without deleting their contents.
- Applied the same safeguard to `build-release.sh`, while preserving strict validation of source assets, isolated staging, and runtime/source ZIP and TAR.GZ outputs. Unknown assets and symlinks remain blocking.
- Updated `.gitignore`, developer documentation, and `--prune` to archive safely. All four active asset files are versioned 2.0.30. Database, user notes, shares and Shared App Core behavior are unchanged.

## 2.0.29 — 2026-12-02

- Added mandatory release checks for versioned CSS/JS: only one current stylesheet and three current scripts are permitted in source, staged GitHub package, runtime ZIP and TAR.GZ. Developer installation also verifies the deployed tree and rejects stale assets; no user data is affected.
- Added a narrowly scoped cleanup utility for obsolete versioned CSS/JS in Git checkouts, plus bilingual instructions to stage deletion of tracked old versions (`git add -A`) instead of accumulating files on GitHub.

- Reworked the four native Nextcloud database table definitions into explicit, literal `hasTable()` / `getTable()` / `createTable()` operations and literal column/index declarations, following the proven FamilyTree migration pattern. Publisher CP21 can now statically identify all schema operations without guessing dynamic table names.
- Kept exactly the same four table names, 32 columns, 7 indexes, types, defaults and non-destructive safety guards as 2.0.28. Existing notes, categories, shares and migration history are not deleted or reset. Repair-step and developer installer behavior remain unchanged.
- Updated app version and versioned frontend file names to 2.0.29; no functional UI changes.

## 2.0.28 — 2026-12-02

- Fixed the developer `install.sh` failure on Nextcloud 35.0.3 where `occ migrations:migrate` is not available. Native migrations and repair steps run through Nextcloud `app:enable` and, only if necessary, the public app-specific upgrade API.
- Added independent **read-only** post-install verification of the four application tables, required columns, primary keys and indexes. Existing user rows, shares, categories, and the 2.0.27 migration history are unchanged.
- Preserved safe code rollback on deployment failures; clarified that native additive database migrations may persist after code rollback. Updated bilingual installation and recovery documentation.

## 2.0.27

- Fixed first-time Nextcloud App Store/OCC database installation by adding native, non-destructive schema migration for all four tables.
- Added install/post-migration schema verification and safe additive recovery for columns/indexes.
- Developer installer now uses native OCC migration history. No existing note, share or category data is deleted.
- CP21 Publisher 0.3.41 schema audit support, with failure on incomplete previously used databases.

## 2.0.26 — 2026-12-02

- Removed the redundant “Double-click title to reset position” subtitle from the Application settings dialog header, without changing its existing positioning behavior.
- Removed unused subtitle CSS and the obsolete translation key from all 11 language catalogs. No changes to notes, database, sharing, notifications or Core.
- Bumped the application and versioned frontend assets to 2.0.26.

## 2.0.25 — 2026-12-02

- Completed translation of the settings-dialog double-click hint in all 11 supported languages. Removed obsolete GitHub update-check and version-comparison labels from translation catalogs.
- Localized visible frontend startup errors and known API validation/permission errors; stable server diagnostic identifiers and HTTP status codes remain unchanged. Unexpected server errors now show a localized fallback, with diagnostic details retained in the browser console.
- Updated desktop sidebar documentation to the collapsible, per-user state. Clarified superseded historical global About references without rewriting the release history.
- Version-only build metadata and frontend asset references updated. No changes to note storage, permissions, notifications, database schema, editor or Core behavior.

## 2.0.24 — 2026-12-02

- Added the administrator-only penultimate **Access and visibility** Settings tab for Widget, Layout, Notifications (with independent Nextcloud and ntfy switches) and app-specific Shared App Core About (Core 0.20.9+).
- Settings-tab visibility is enforced by the server, stored in the application configuration. A widget tab revealed to regular users stays read-only.
- The About checkbox saves `hc_stickynotes/core_about_visibility` using the Sticky Notes admin-only endpoint; Core 0.20.9 refreshes this app policy without changing other apps or technical permissions.
- Hidden tabs do not erase saved preferences, tokens, notes or notification delivery; no schema, editor or data migration.

## 2.0.23 — 2026-12-01

- On desktop, note totals (Total / Active / Completed) now appear to the right of the application title on the same row; the installed version remains below the title. Narrow and touch layouts are unchanged. Existing counts and calculation logic are preserved.


## 2.0.22 — 2026-12-01

- Removed the redundant standalone About entry from the sidebar; the single entry is now **Application settings → About**, with full/restricted content rendered by HC Shared App Core.
- Fixed oversized HC Shared App Core logo in About: removed broad `height:auto` rules that affected shared-component graphics; About image dimensions are additionally bounded locally.
- No changes to note data, database schema, ntfy or sharing. About is now controlled per app from 2.0.24 onward; see the current settings documentation.


## 2.0.21 — 2026-12-01

- Unified About with the FamilyTree settings-tab pattern; the full and restricted views are both rendered by Shared App Core (including publisher and testing credits).
- Added the desktop sliding sidebar ear; its expanded/collapsed state is saved per Nextcloud user without changing other preferences.
- Replaced the nested New sticky note toolbar action with a responsive full-width button to prevent clipped text.
- Kept mobile/touch drawer, note data, access rights, ntfy and Dashboard settings unchanged.

## 2.0.20 — 2026-12-01

- Fixed restricted About behavior under Core administrator-only policy: regular users retain the About entry and see a limited locked card without administrator information; the full common Core About remains available only to authorized users.
- Added localized access/locked notices to all 11 languages. No changes to note data, sharing, notifications, or database schema.


## 2.0.19 — 2026-12-01

- Moved the existing status/ownership buttons (All, My notes, Assigned to me, Shared and Done) into a separate collapsible **Filters** tree next to the **Categories** tree. Search, sorting and personal page-size selection remain in that group. Filtering rules and note visibility are unchanged.
- Fixed New sticky note toolbar sizing inside the desktop sidebar and mobile drawer; removed the unnecessary horizontal scrollbar without changing the Core toolbar action.
- Historical layout (2.0.19): desktop sidebar was initially always visible/vertically scrollable; since 2.0.21 it is collapsible per user. Touch phones/tablets use a slide-out drawer. Added documentation and updated versioned assets to 2.0.19. No database or note-data changes.

## 2.0.18 — 2026-12-01

- Advanced the release version to 2.0.18 for installation and update through the Nextcloud App Store / OCC. Synchronized `info.xml`, versioned JS/CSS files, template and controller asset references, build verification, and current documentation.
- Includes the FamilyTree-style app header (icon, name, installed version), sidebar New note action and collapsible category tree prepared in the previous 2.0.17 candidate. No database or note-data migration; no other functional changes in this version bump.

## 2.0.17 — 2026-11-30

- Unified the header with FamilyTree: the approved application icon, name and a small installed-version label. Moved New sticky note to the top of the left sidebar (the same drawer on touch devices) and grouped categories into a collapsible tree section. Note data, filters, pagination and permissions are unchanged.

- Dashboard widget columns and rows are now **global administrator-only configuration** with a server-side admin check (unauthorized writes return HTTP 403) and a separate endpoint from per-user preferences. Previous per-user widget keys are preserved but no longer used.
- Updated both READMEs and EN/CZ guides with an ownership/storage matrix for each setting; localized new UI strings into all 11 supported languages.

- Desktop sidebar remains visible and independently scrollable; only touch phones/tablets use the sliding drawer. Long category and menu labels are truncated visually with a tooltip.
- The default filter includes all active accessible notes while respecting each account’s pagination (24 notes per page for new accounts). The optional “No pagination” mode is separate; all previously saved choices, including unlimited, remain unchanged.
- Per-user display settings for assignees, categories and due dates; hiding metadata never changes assignments, sharing, deadlines or notifications.
- Updated all 11 language catalogs; Core, the HTML editor and note storage are unchanged.

- Fixed note action buttons overlapping assignee/group and due-date badges (GitHub issue #3). Actions now use a separate footer row and metadata wraps to the note width; no note data or permission changes.

- Integrated Core 0.19.1 About using the supplied bindVisibility/getPolicy/mount/dialogs.open contract, with Core-managed visibility.
- Refined FamilyTree-like responsive layout: a compact desktop sidebar and an overlay drawer on phones/tablets.
- Expanded editor capability inventory for a separate future Core implementation; no content migration in 2.0.17.

- Moved note filters, categories and sorting into a compact left navigation panel on desktop, with the existing mobile overlay preserved (GitHub issue #2).
- Moved style and application settings actions to the bottom of the navigation panel; kept New note prominent in the header.
- Removed the redundant GitHub update-check button; About continues to mount through Shared App Core and supplies publisher, website and tester credit metadata.
- Kept ntfy and all other application preferences per-user, without modifying saved tokens, note content, shares, database tables or permissions.
- Historical note (2.0.17): Core About administration was not yet integrated. It was later replaced with the per-app policy in 2.0.24 (Core 0.20.9+). The common editor conversion is still not part of this version.

- Folded ntfy server details behind a disclosure in the per-user Notifications tab; the channel toggle and saved configuration are unchanged.

## 2.0.16 — 2026-11-27

- Validated share recipients against existing Nextcloud users and groups; invalid permissions and assignees are rejected with HTTP 400 without storing a share.
- Share recipient lists are now only returned to the note owner; other readers retain their appropriate note access.
- Prevented empty or wildcard-only directory enumeration through the user/group search endpoint; two meaningful search characters are required and results are capped.
- Hardened ntfy target URL and topic validation, required HTTPS when using an authorization token (including existing saved tokens), disabled HTTP redirects and verified 2xx HTTP responses. Plain HTTP without a token is still allowed but exposes notification contents in transit.
- Added 256 KiB input limits for plain note content and rich-text editor HTML, plus layout and token validation limits.
- Deleting a note now cleans up its owner-scoped rich-text formatting, while note and share deletion are transactional.
- Preserved assignments during partial note updates and correctly handled due-date changes/removal.
- Preserved all 11 localized metadata entries, approved SVG icon and externally hosted screenshots. No schema migration or existing-note content changes.
- Ran local PHP/JS checks, Publisher-style packaging and isolated authorization smoke tests. Full Nextcloud 35 integration is required before publication.

## 2.0.15 — 2026-11-27

- Fixed the fatal error when opening Sticky Notes on Nextcloud 35: `PageController` now injects the supported `OCP\App\IAppManager` interface instead of the removed/nonexistent `OCP\IAppManager`.
- Added a build-time regression check for the Nextcloud 35 dependency-injection interface.
- Corrected App Store screenshot links to the publicly reachable `hacesoft/nextcloud-stickynotes` raw GitHub URL path. The original images and icon are unchanged and remain outside the installed runtime.
- Updated versioned frontend assets and CZ/EN documentation; no database, note-content, permission or schema migration.

## 2.0.14 — 2026-11-12

- Expanded and reformatted App Store `info.xml` with localized names, summaries and full descriptions in all 11 supported languages; removed redundant user/admin/developer Resources links while retaining the project homepage.
- Moved the three existing App Store screenshots to the repository-root `screenshot/01.png`, `02.png` and `03.png` without changing their image data.
- Updated `appinfo/info.xml` to reference those public GitHub URLs directly. Removed the optional separate thumbnail references; Nextcloud can use the original screenshot as its preview.
- Removed App Store screenshot copies from the installed application runtime; screenshots remain in the public source repository only.
- Updated the EN/CZ README image references and the single-archive Publisher build process. No user data or database migration.

## 2.0.13

- Improved category management with a compact settings layout and double-click/Enter editing for editable categories.
- Added in-app category name history and suggestions, independent of browser autofill; suggestions open on interaction and use the full dropdown width.
- Improved note loading after API responses and user feedback when note data is temporarily unavailable.
- Preserved notes, sharing, icons and the existing stored data format; no content format migration in this release.
- Updated bilingual installation and release documentation: App Store signed installation is the primary path; `install.sh` is developer-only.
- Compatible with Nextcloud 35 and PHP 8.3+; requires Hacesoft Shared App Core 0.18.8+.

## 2.0.12 — 2026-10-20

- Compatible with Nextcloud 35 and PHP 8.3+.
- Requires Hacesoft Shared App Core 0.18.8+.
- No change to the stored note format.
