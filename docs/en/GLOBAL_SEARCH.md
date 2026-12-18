# Nextcloud unified search (since version 2.0.35)

**Sticky Notes** registers a provider in Nextcloud 35 unified search. Enter at least two characters in the global search box to search note titles and plain-text content. Selecting a result opens that specific note in Sticky Notes.

## Permissions and privacy

Search runs locally on the Nextcloud server, not through an external service. Every query uses the searching user's server-provided identity and current group memberships. Only owned, directly assigned, group-assigned, user-shared, and group-shared notes are eligible. Other users' private note titles and content must not appear. Opening a result is subject to the app's normal access check again.

Results are paginated (up to 50 entries per request), ordered by recent modification. Search terms are bounded and SQL LIKE metacharacters are escaped. Preview text excludes HTML tags. No third-party index or extra search database is introduced.

## Initial limitations

This version uses database LIKE over titles and plain-text note content. It does not provide a full-text index, language-aware stemming or guaranteed accent-insensitive matching (that depends on the database collation). Rich-text HTML kept separately from plain note content is not searched independently. Category names and tags are not separately indexed yet.

## Post-installation checks

1. Search for text from a note in Nextcloud's main search box.
2. Verify that **Sticky Notes** results open the corresponding note directly.
3. Check two user accounts: a private note must remain invisible to the other user, while properly shared notes must appear.
4. Check direct/group assignments and multiple pages of matches.

**Development check:** `php scripts/check-global-search.php` (isolated test with stubbed interfaces). It is not a substitute for a live Nextcloud integration test.
