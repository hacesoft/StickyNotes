[🇨🇿 Česky](../cz/SETTINGS_CZ.md) | [🇬🇧 **English**](../en/SETTINGS.md)

# Application settings

[English](SETTINGS.md) | [Česky](../cz/SETTINGS_CZ.md) | [← Documentation](../en/README.md)

Application settings are opened with the **gear** button. Category/style management remains separate from normal application settings.

## Access and visibility – administrators only (2.0.26)

A new **Access and visibility** tab appears immediately before **About**, visible **only to Nextcloud administrators**. It controls which settings regular users can see:

| Setting | Default | Effect |
|---|---|---|
| Widget | Hidden | Administrator may reveal a read-only tab; global row/column edits remain **admin-only** |
| Application layout | Visible | Personal pagination, layout and note metadata controls |
| Notifications | Visible | Parent visibility toggle, **not** a delivery on/off switch |
| └ Nextcloud notifications | Visible | Personal built-in notification settings |
| └ ntfy notifications | Visible | Personal ntfy server, topic, encrypted token and test action |
| Restrict About to administrators | Off (`all`) | When enabled (`admin`), ordinary users see the **restricted locked About** and administrators see the full card; other apps are unaffected |

Hiding a tab or notification subsection **does not delete any saved user preference or token, and does not stop existing notifications**. Administrators continue to see all tabs. The backend protects global configuration and prevents restricted personal settings from being overwritten via direct API calls.

Widget, Layout and Notification visibility is stored in the Sticky Notes global app configuration key `settings_visibility_v1`. The **About** restriction is saved by the protected Sticky Notes endpoint under `hc_stickynotes/core_about_visibility` (`all` or `admin`). Core 0.20.9 reads and renders this app-specific policy. Other Hacesoft apps and Core technical-information policy are not changed.

These controls only govern settings visibility and editability. They do not grant note-reading rights or modify anyone else's notification preferences.

## Dashboard widget settings – administrators only

Only a **Nextcloud administrator** may change the widget's **column count (1–4) and row count (1–6)** via Sticky Notes → **Settings → Widget**. The resulting dimensions are shared by every account. Regular users do not see this tab by default; administrators may reveal it in read-only mode. The server always rejects unauthorized changes (HTTP 403). Values are stored in the application's **global configuration**, not user preferences. The defaults are **2 columns × 4 rows**.

Old per-user `widget_columns` / `widget_rows` keys are not deleted, but the new widget no longer reads them. Changes take effect on the next Dashboard load.

This does **not** disable ordinary Nextcloud per-user Dashboard customization (such as showing or hiding the widget). Only the layout *inside* the Sticky Notes widget is administrator-managed.

## Pagination and layout

Page size is a per-user preference (12, 24, 36, 48, 72, or **No pagination**). New accounts start with **24 per page**, while previously saved settings are preserved. The **All** filter includes all accessible active notes across pages; it does not disable pagination. Page size also applies to filtered, categorized, and searched notes. Workspace width is a separate preference. The application includes a responsive layout for the main page, filters, pagination, settings, categories, and dialogs. On narrow phones the note board switches to a single column and controls are constrained to the viewport.

The layout adapts to phones, tablets, and desktop browsers.

## Notifications

Notification preferences are per user. Each user can independently enable built-in Nextcloud notifications and optional ntfy delivery. ntfy supports a custom server URL, topic, optional access token, and a **Send test notification** action.

Selectable events include direct assignment, group assignment, sharing, task completion/reopening, and deadline notifications at 24 hours, 1 hour, and due-now. See [Notifications](../en/NOTIFICATIONS.md).

## Sticky note appearance

Optional natural tilt and shadows are available. Categories can define their own colors, icons and marker styles. See [Categories and appearance](../en/CATEGORIES.md).

## Help

**Show detailed help** reveals additional explanations next to settings.

## About

The **About** card is rendered by HC Shared App Core 0.20.9+. An administrator controls **only Sticky Notes** About restriction in Access and visibility. The application stores `core_about_visibility=all|admin`; other apps are independent. Core protects full metadata server-side; this setting does not alter Core technical-information access.

In **administrator-only** mode, regular users may open a restricted locked About card; only authorized users receive the full About content and administrator settings. Core remains the only source of authorization policy.


## Who controls each setting and where it is stored

| Setting | Who controls it | Where | Storage | Default |
|---|---|---|---|---|
| Dashboard widget columns and rows | **Nextcloud administrator only** | Settings → Widget | Global Sticky Notes `app_config` (`widget_columns`, `widget_rows`) | 2 × 4 |
| Notes per page | Each user | Settings → Layout / pagination selector | Personal `user_config` (`page_size`) | 24 |
| All filter, search and categories | Each user | Left panel | Current view; no changes to note data or pagination | All active accessible notes |
| Show assignments, categories, due dates on cards | Each user | Settings → Layout | Personal `user_config` (`show_assignees`, `show_categories`, `show_due_dates`) | Visible |
| Tilt, shadow, board width and sorting | Each user | Settings → Layout / left panel | Personal `user_config` | User defaults |
| ntfy, token, Nextcloud notifications and event types | Each user | Settings → Notifications | Personal configuration; ntfy token encrypted | ntfy disabled |
| System categories and styles | Nextcloud administrator | Category management | Shared application data/configuration | Administrator-defined |
| Personal categories and styles | Category owner | Category management | Personal data/configuration | User-defined |
| Sticky Notes About restriction | **Nextcloud administrator only** | Access and visibility | App configuration `hc_stickynotes/core_about_visibility` | Off (`all`) |

Visual preferences never modify note content, ownership, sharing or access rights. Selecting the **All** filter does **not** disable pagination. Existing user `page_size` values, including an explicit zero for unlimited paging, remain unchanged on upgrade.

## Left sidebar: Categories and Filters (2.0.19)

On desktop the sidebar can be hidden or shown with the edge tab; when expanded it scrolls independently. The state is saved per user. The **New sticky note** button fits its full width. Two independent collapsible sections follow:

- **Categories** – All categories and existing system/personal categories. Picking a category filters the view only.
- **Filters** – All, My notes, Assigned to me, Shared and Done, plus sorting, notes per page and search.

**All** means all accessible active notes, subject to the personal page size (default 24). Each section can be collapsed separately. Long category labels use an ellipsis with the full name available on hover. On touch phones/tablets the sidebar appears as an overlay drawer. No note content, permissions or saved preferences are changed.


### Desktop sidebar (2.0.21)

The left panel can be expanded/collapsed using the edge tab. The authenticated user’s preference is stored in Nextcloud user settings (`sidebar_expanded`), not globally and not in browser localStorage. The separate `/api/settings/sidebar` endpoint changes only this value. The About tab is provided by Shared App Core, including the restricted card.

### About (2.0.22)

Open **Application settings → About**. There is no separate About item in the left menu. Core renders full or restricted content according to the policy saved for Sticky Notes in `core_about_visibility`.
