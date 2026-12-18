# Protection against concurrent note edits (since 2.0.34)

The editor remembers the note's integer `revision` on opening. Saving sends that original revision together with the text and HTML formatting. The server uses an atomic conditional database update (`WHERE revision = <original value>`) and increments the revision after a successful write.
If another user changed the note in the meantime, the API responds with HTTP **409** and `NOTE_CONFLICT`.

**Conflict behavior:** the editor remains open, unsaved edits are preserved on screen, and a localized warning is displayed. The user can copy the draft before reloading. Automatic merging is not implemented.
The completion and deletion endpoints also require the original revision. Sharing continues to enforce its existing server-side permissions.

## Update and migration

Native migration `Version2000Date20261216000000.php` adds only a `revision` column to `hc_stickynotes_notes`, defaulting to **1** for existing rows. The previous migration remains unchanged. This does not drop any data or recreate missing tables. Back up the database before upgrading.

## Acceptance scenarios

1. Open a shared note using two accounts.
2. Account A saves an edit, advancing the revision.
3. Account B saves its stale edit: the server must return HTTP 409 without overwriting A; B's unsaved text must remain in the editor.
4. Repeat for task completion and note deletion.
5. Confirm HTML formatting, categories, assignments and notifications are preserved after successful saves.
6. Exercise a real database backup upgrade and a clean install in isolated Nextcloud on supported database engines.

**Limitations:** Publisher CP21 and a real Nextcloud 35 integration test are still required. Rich HTML remains stored in the owner's configuration; the main note save now includes formatting in the same server operation. The shared Core editor migration and automatic three-way merging are separate future features.
