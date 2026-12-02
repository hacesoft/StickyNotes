[🇨🇿 Česky](../cz/MOBILNI_LAYOUT.md) | [🇬🇧 **English**](MOBILE_LAYOUT.md)

# Sticky Notes: mobile layout

Current behavior: 2.0.26 (desktop refinement since 2.0.21). The app uses the Shared App Core Layout API on Nextcloud 35.

The board has one Core main scroll area. On a phone, **Filters** opens category, status, sorting and search controls in a drawer. Choosing a category or status closes the drawer, leaving the main viewport for notes. The editor and settings scroll inside dialogs that adapt when the keyboard opens.

## Check on a phone

Pinch the board, pan horizontally, and open a long note and settings. Open the keyboard in a form and check that Save remains reachable.

## Category and filter trees (2.0.19)

The touch drawer has separate collapsible **Categories** and **Filters** groups. Filters include notes per page, search and sorting. New sticky note fits the drawer width without horizontal overflow. On desktop, the same controls are in a vertically scrollable left sidebar. The edge tab allows users to collapse or expand it; the expanded state is saved per Nextcloud account (`sidebar_expanded`).
