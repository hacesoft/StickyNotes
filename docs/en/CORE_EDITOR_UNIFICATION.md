# Shared App Core editor modernization – Sticky Notes capability inventory

> **Historical planning document:** the editor inventory is based on version 2.0.19. Release 2.0.33 continues to store rich-text note content as HTML; this document does not describe a completed migration to Core Markdown.

The Sticky Notes 2.0.19 baseline used two contenteditable HTML surfaces (rich title and body) with the following actions: Undo/Redo; paragraph; H1/H2/H3; blockquote; preformatted code; bold, italic, underline, strikethrough; left/center/right alignment; bulleted and numbered lists; insert/remove link; insert a 2×2 table; insert a checklist symbol `☐` (not a real checkbox); emoji categories/search/recent items; selection preservation; plaintext synchronization. The paper's colors/patterns, categories, assignment, due date and sharing belong to the Sticky Notes app rather than the editor.

This baseline implementation uses the deprecated `document.execCommand` DOM editing API. Modernize Core with a proper rich-text document model and optional WYSIWYG/source/preview modes; do not silently lose HTML-only features (underline, alignment, tables) when exporting Markdown. Preserve browser accessibility, secure HTML sanitization, selection/history behavior, mobile touch input and explicit cleanup. Keep storage and permission checks in each consuming application. HTML-to-new-format migration is a separate, reversible, batch-tested project; no automatic conversion is part of 2.0.19.

See `docs/cz/CORE_EDITOR_SJEDNOCENI.md` for the detailed function-by-function checklist.
