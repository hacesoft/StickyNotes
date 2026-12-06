[🇨🇿 Česky](../cz/MOBILNI_LAYOUT.md) | [🇬🇧 **English**](MOBILE_LAYOUT.md)

# Sticky Notes: mobile and tablet layout (2.0.33)

**Current behavior in 2.0.33:** the application uses the HC Shared App Core layout integration on Nextcloud 35. The touch interface has a single vertical scrolling region for the note board; the category/filter menu scrolls independently in an overlay drawer.

## Scroll through the board

On a phone or tablet, **swipe up or down on the note paper, title, body, or the gaps between notes** to reach notes farther down the board. Scrolling does **not** require Manual order or the ⠿ drag handle. Version 2.0.32 added touch reordering; version 2.0.33 fixed the separate issue that prevented reaching notes below the first visible cards.

On smaller devices, the left menu opens as an overlay drawer. **Categories** and **Filters** are independently collapsible sections, containing category selection, status, sorting, search and notes-per-page options. The **New sticky note** button fits the drawer width. The desktop sidebar can be collapsed with the edge tab, with its state remembered per Nextcloud user (`sidebar_expanded`).

## Check on a phone or tablet

With at least six notes on the board, swipe vertically from the first to the last and back, starting on card titles, bodies and gaps. Repeat in portrait and landscape, with the menu open and closed. Also check the editor and settings dialogs and ensure the Save button remains reachable when the on-screen keyboard is open.

## Reorder notes by touch (introduced in 2.0.32)

Under **Application settings → Layout**, select **Manual order**. On a touch device, the **⠿** drag grip appears in the right side of a note heading. Place a finger on the grip, drag the note onto another note within the same pinned/unpinned group and release. The new sequence is saved using the same API as desktop drag-and-drop.

Pinned notes may only move among pinned notes, and unpinned notes among unpinned notes. Moving near the board's upper or lower edge supports automatic scrolling. **Outside the ⠿ grip, a normal swipe scrolls the board** instead of changing note order. The grip is absent in non-manual sorting modes. This feature changes the *order* of notes, not their absolute screen coordinates.
