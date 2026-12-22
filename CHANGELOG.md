# Changelog

## 1.6.1 — 2026-12-22

- Fix frontend search crashes when Symfony removes the private logger from the public container. Inject it into the search service for music fallback and group error handling.
- Clear the production cache after upgrading from 1.6.0. No migration or reindex is needed.

## 1.6.0 — 2026-12-22

- Add optional Meilisearch music search with field and usage filters, sorting, pagination and SQL fallback in the unified search module.
- Build the separate music index with `auriga:search:index --music-only` before setting `AURIGA_MUSIC_SEARCH=1`. Regular index runs then synchronize music too. Both API keys need appropriate access to the additional index.
- No database migration from 1.5.1. See [NAS setup](examples/search-meilisearch.md#musik-auf-meilisearch-umstellen) for activation and rollback.

## 1.5.1 — 2026-12-22

- Reduce crawlable music search combinations by using GET forms for sorting and marking search, filter and pagination links as nofollow.
- Preserve existing search URLs, page size and multiple usage filters. Refresh assets and clear the Contao cache. No database migration or reindex is needed when upgrading from 1.5.0.

## 1.5.0 — 2026-12-17

- Add continuous story playback to adventure overviews for members with archive access. Use existing protected recordings and story ranges in chapter and hour order.
- Add chapter navigation, 15-second skips, a shared timeline, missing chapter notices and Media Session controls.
- Save listening progress per adventure and member across devices. Run Contao migrations to add `tl_member.aurigaStoryProgress`, refresh assets and clear the cache.
- Full local broadcast list template overrides need the new `adventure_player` block. No audio conversion or search reindex is needed.

## 1.4.49 — 2026-12-15

- Keep the Spotify switch visible in unified search by limiting label and checkbox styles to the search form.

## 1.4.48 — 2026-12-09

- Add compact Spotify search links beside music titles in broadcast, DPI, unified search, song details and special music templates without adding a column.
- Add an accessible toggle, hidden links by default, and a browser-wide preference synchronized across pages and tabs; gracefully handle unavailable storage.
- Load shared bundle assets automatically. No Spotify API, database migration or reindex required; full local template overrides need the new includes.

## 1.4.47 — 2026-12-06

- Remove broadcast storycontent and lexicon description editors/schema definitions and all legacy database-text fallbacks. Frontend and search use assigned Markdown files exclusively.
- Retain the story flag and adventure short descriptions. Lexicon entries without a Markdown file show the unavailable notice and are excluded from indexing.
- Existing obsolete database columns are not automatically dropped. Update the search index to remove any legacy text-only lexicon documents.

## 1.4.46 — 2026-12-06

- Remove the 1,000-result cap from story/lexicon pagination. Each index synchronization sets Meilisearch maxTotalHits to the complete document count, so it grows with the archive.
- Keep per-page choices unchanged; music results already had no 1,000-result total cap.
- Verify access to results 1,001–1,005 against a real Meilisearch instance. Run `auriga:search:index` after updating to apply the new pagination setting.

## 1.4.45 — 2026-12-06

- Retain the session's page-size preference when entering search via broadcast/song links or explicit scopes without a result count; explicit counts still take precedence.
- Distinguish scope tabs with an underline from filled action buttons and the outlined reset action.
- Regression tests cover legacy links, explicit counts and returning to search. No index update required.

## 1.4.44 — 2026-12-06

- Sort music results by clicking title, artist, album, year, label code, broadcast or usage headers; toggle direction, show accessible sort state and sort before pagination.
- Add relevance and ascending/descending adventure/chapter sorting for story results. Remember both sort choices with filters and preserve them in links.
- Configure Meilisearch sortable attributes and prioritize explicit sorting; relevance remains the default. Run `auriga:search:index` once after updating to apply the index settings.
- Validate SQL ordering/pagination, state and links, and real Meilisearch numeric ordering.

## 1.4.43 — 2026-12-06

- Replace legacy special-music GIF icons with a consistent SVG set: gold star for Wunderwerke, blue waveform for background music and teal jukebox for Musicbox von Cayo Coco.
- Use the icons in broadcasts, song details, DPI, special-music elements and unified search, with accessible labels and explicit dimensions.

## 1.4.42 — 2026-12-06

- Match music search results to broadcast tables: striped rows, cover images, genre names and existing Musicbox/Wunderwerk icons.
- Link music metadata to field searches, covers and genres to song details, usage icons to collections and broadcast references to broadcasts.
- Preserve filter memory and pagination. No database migration or reindex required.

## 1.4.41 — 2026-12-06

- Remember unified-search filters and page size per frontend module in the visitor session, without storing the query or page number. Explicit full search links and legacy DPI links override remembered preferences.
- Add Filter zurücksetzen to clear saved preferences, restore default filters and keep the current query. Explicit form state ensures unchecked music usage boxes stay unchecked.
- Cover session restoration, query-only searches, empty checkbox selections, legacy links and reset in module tests. No migration or reindex required.

## 1.4.40 — 2026-12-06

- Render every unified-search music result group as a compact semantic table with song, artist, album, year, label code, usage and broadcast columns; keep wide tables scrollable on small screens.
- Add selectable page sizes of 10, 20, 50, 100 and 1000 for full music/story/lexicon result lists. Preserve the choice in filters and pagination, accept legacy DPI results values and respect Meilisearch’s 1000-hit boundary. Overview previews remain three hits per group.
- Test variable limits/offsets, invalid sizes, state persistence, Meilisearch pagination and table markup. No migration or reindex required.

## 1.4.39 — 2026-12-06

- Combine music, adventure stories and lexicon in Auriga-Suche with grouped previews, dedicated result pages and responsive, accessible filters.
- Search music directly in the existing database by title, artist, album, year or label code; support OR-combined background music, Wunderwerke and Musicbox usage filters, including browsing without a query. Preserve broadcast-specific usage and readable broadcast links.
- Keep legacy DPI modules/URLs working; accept their search/field parameters on the unified page. Add an optional song target page and isolate search-group failures so music remains usable without Meilisearch.
- Test real database queries, state/pagination, module orchestration, partial failures and escaped Twig rendering; visually check desktop and mobile layouts. No schema migration or reindex required.

## 1.4.38 — 2026-12-06

- Identify the broadcast/adventure/chapter/hour or lexicon entry and missing UUID when search indexing encounters a stale file assignment. Avoid suggesting that synchronization necessarily repairs old UUID references.

## 1.4.37 — 2026-12-06

- Add Meilisearch-backed AurigaSearchEngine and an explicit, incremental story/lexicon index command with dry-run, task verification and missing-source protection.
- Add the Auriga search frontend module with responsive form, filters, pagination, escaped snippets and stable story-section links.
- Prepare opt-in hybrid search without configuring an embedding provider; document the NAS service and Contao setup.

## 1.4.36 — 2026-12-04

- Fix broadcast saves by registering the special-alias callback as a public service with its database dependency; use the injected connection in the callback.
- Cover Contao callback resolution and regular/special broadcast saves with an in-memory database regression test.

## 1.4.35 — 2026-12-04

- Fix the adventure edit action to open the adventure record instead of its broadcast list, including the parent-header edit action.
- Add a separate Show broadcasts operation with German and English labels.
- Correct the German Titel label and field help text. No schema or frontend asset changes.

## 1.4.34 — 2026-12-04

- Prefer optional `ptw_NNN_compact.webp` artwork on broadcast pages, falling back to the panorama; explicit image assignments retain priority.
- Give compact headers equal-width text/image columns, separate adventure numbering and title, and native painted image edges without polygon clipping or CSS masks.
- Place header text above the image on mobile and correct text contrast. Use a gentle lower-left gradient instead of a dark box or full-width shading on panoramas.
- No database schema changes. Replace older site-level compact CSS overrides to remove their polygon mask.

## 1.4.33 — 2026-12-04

- Add optional adventure illustrations: automatic `ptw/NNN/ptw_NNN.webp` lookup below the module archive root, manual override, alternative text and crop focus. Requires the new optional `tl_adventure` fields.
- Render a panorama on adventure overviews and a compact image/text header on broadcasts, with mobile stacking and the original layout when artwork is absent. Generate cached responsive image derivatives without publishing the recording archive.
- Preserve the adventure selector state across navigation while collapsing it after an adventure is selected. Include article layout and table-width CSS examples.
- Validate PHP syntax, archive-path conventions and Twig rendering with and without artwork.

## 1.4.32 — 2026-11-29

- Add a locally bundled 3D lexicon tag cloud with linked terms, pause/list controls, keyboard focus pause, responsive resizing and reduced-motion/list fallbacks.

## 1.4.31 — 2026-11-29

- Resolve relative episode Markdown links under archive directories that do not contain a literal `ptw` path component, while validating adventure folder and filename numbers.

## 1.4.30 — 2026-11-29

- Persist automatic aliases for flagged special broadcasts during migration and backend saves. Share aliases across hours of the same date, retain manual/existing aliases, and allocate later additions above existing suffixes.

## 1.4.29 — 2026-11-29

- Add adventure/episode broadcast routes and explicit stable special aliases, update generated links, and retain legacy date routes. Requires `tl_broadcast.routeAlias`.

- Resolve extensionless PTW transcript links and fall back to adventure number, episode and hour when an exact recording assignment is unavailable. Generate readable broadcast routes when unambiguous; retain legacy date URLs as a fallback.

## 1.4.28 — 2026-11-29

- Combine the final lexicon letter ranges into U–Z, yielding six alphabetical sections.

## 1.4.27 — 2026-11-29

- Add configurable lexicon overview layouts: plain list, A–Z sections and four-letter ranges, with extensible Twig blocks and accent-aware grouping. Requires the `tl_module.aurigaLexiconLayout` schema field.

## 1.4.26 — 2026-11-28

- Select Markdown files for lexicon entries; preserve existing database descriptions as a fallback until a file is assigned.
- Resolve relative Markdown links between lexicon entries and broadcast transcripts using file assignments and configurable Contao target pages. Preserve fragments, add heading anchors, and render unresolved references as text without scanning archive directories.

## 1.4.25 — 2026-11-25

- Prefer Markdown sidecars of assigned recordings for broadcast adventure text. Show timestamped narrative/recap sections without document metadata, moderation or closing credits; retain database fallback and disable broadcast page caching so file edits appear on the next request.

## 1.4.24 — 2026-11-25

- Extend recording migration with `--archive-root` to locate referenced MP3s that are not yet in `tl_files`. Dry-run reports pending registrations; apply registers individual files through Contao Dbafs and stores their UUIDs transactionally. No recursive archive scan is performed.

## 1.4.23 — 2026-11-25

- Add `auriga:migrate-recordings` to transfer historic recording filenames and path-based selections into the backend file tree as binary UUIDs. Preserve multiple recordings and existing selections; report missing or ambiguous references without modifying those broadcasts.
- Default to a dry-run report; explicit `--apply` creates a byte-exact backup and applies changes transactionally without deleting legacy assignments or touching audio files.

## 1.4.22 — 2026-11-22

- Load song translations explicitly in DPI so direct search requests render cover, musicbox and marvel labels without undefined-array warnings.

## 1.4.21 — 2026-11-19

- Remember full-broadcast/story-only choices per Contao member, synchronize supported players on the current page and restore the account preference on future visits. Requires the new `tl_member.aurigaPlaybackMode` database column.

## 1.4.20 — 2026-11-19

- Detect validated JSON `.story` sidecars in both archive views and offer full-broadcast/story-only playback with range navigation, a condensed timeline and stopping at the final range.

## 1.4.19 — 2026-11-18

- Use a unified audio player for all recordings, with play/pause, seeking, time display, volume/mute, loading/error feedback and automatic pausing of other recordings. Disable chapter navigation without LRC marks; retain native controls without JavaScript.

## 1.4.18 — 2026-11-18

- Compact the chapter player into icon navigation and a one-line current-segment selector. Expand full titles inline, close the list after selection, and support Escape and visible keyboard focus.

## 1.4.17 — 2026-11-18

- Add automatic LRC segment navigation to archive-browser and broadcast-list audio players, with previous/next buttons, clickable timestamps and current-segment highlighting. Preserve protected playback and the standard player for recordings without valid sidecars.

## 1.4.16 — 2026-11-18

- Preserve DPI search terms, fields and page sizes in shareable URLs; redirect submitted forms to GET requests, fix returning to page one, clamp outdated page numbers and use stable result ordering.
- Show an explicit message for searches without matches.
- Give search results uniform square covers, column classes and a responsive mobile layout; update the inherited Bootstrap example.

## 1.4.15 — 2026-11-17

- Add an Auriga lexicon backend with unique stable aliases, Markdown descriptions and publication control, plus a frontend overview/detail module with safe Markdown rendering and overridable Twig blocks.

## 1.4.14 — 2026-11-17

- Render adventure transcripts as safe CommonMark Markdown, supporting emphasis, person links, headings and plain-text timestamps. Preserve soft line breaks in existing text; escape embedded HTML and reject unsafe link schemes.

## 1.4.13 — 2026-11-17

- Display non-empty adventure transcripts after background music in the broadcast template, with preserved line breaks, HTML escaping and overridable Twig blocks.

## 1.4.12 — 2026-11-17

- Add a large plain-text adventure transcript field (`tl_broadcast.storycontent`, LONGTEXT), shown when Story is enabled in the broadcast editor.

## 1.4.11 — 2026-11-16

- Fix the broadcast preview in the adventure backend by using the namespaced Contao Date class; add coverage for the registered child-record callback.

## 1.4.10 — 2026-11-15

- Allow cover editors to remove cover assignments for all songs with the same album title and label code, including compilations. Require a valid CSRF-protected POST and prevent automatic reassignment while preserving image files and other albums.

## 1.4.9 — 2026-11-15

- Give special music its own scoped stylesheet with 4rem square cropped covers, matching placeholders, vertically centered cells and non-wrapping years. Replace legacy 22px cover dimensions with 64px dimensions.
- Extend chapter navigation regression coverage to the inherited Bootstrap template.

## 1.4.8 — 2026-11-15

- Replace chapter navigation PNGs with inline Lucide chevron SVGs, accessible labels and disabled states.
- Automatically load scoped button styles with keyboard focus and touch-friendly targets; update the Bootstrap wrapper example.

## 1.4.7 — 2026-11-15

- Mark the selected adventure with active row/link classes and aria-current in the adventure list.
- Update the Bootstrap example and provide scoped highlight CSS compatible with existing row overrides.
- Verify selected, missing, invalid and unknown adventure parameters in the Contao integration suite.

## 1.4.6 — 2026-11-14

- Replace the large disc placeholder with a square light-gray SVG containing a small, thin gray music note in broadcast lists, background music, special music and search results.
- Keep the existing cover sizing CSS compatible; use a new asset filename to avoid stale disc images in browser caches.

## 1.4.5 — 2026-11-14

- Replace the CD GIF placeholder in broadcast tracks, background music, special music and search results with the Lucide disc SVG; include its license.

## 1.4.4 — 2026-11-14

- Match both album and label code corrections by the original album/label pair, independently of artist. Update both fields together so simultaneous changes cannot affect the destination group.
- Update editor guidance and regression coverage for the new grouping.

## 1.4.3 — 2026-11-14

- Propagate album corrections to songs with the same original artist and album; propagate label code corrections only within the same original artist/album/label group.
- Save the corrections transactionally, match exact values, and explain the affected scope in the editor.
- Test simultaneous artist/album/label changes, other label codes, unrelated artists, and existing destination albums.

## 1.4.2 — 2026-11-14

- Allow members of the configured cover administrator groups to edit the current song’s title, artist, album, year and label code.
- Add an inheritable Bootstrap-compatible `song_editor` form with Contao request tokens, server-side permission checks and field validation.
- Reset session cover suggestions after metadata changes, preserve existing covers, and redirect after successful saves.
- Disable public caching of the personalized song view and add isolated metadata editing integration tests.

## 1.4.1.2 — 2026-11-12

- Add automatically loaded, scoped CSS for a compact MediafileBrowser table with vertically centered cells and separate date/time lines.
- Display entries as labelled cards below 992px with full-width audio controls and wrapping filenames beside their icons.
- Add column classes and configurable CSS variables for font size, player width and borders.
- Preserve download authorization and existing template date data; document custom-template requirements.
- Validate rendered metadata, stylesheet registration, navigation and protected downloads in the isolated Contao integration tests.

## 1.3.0 — 2026-11-11

- Target PHP `^8.3`, Contao `~5.7.0` and Symfony `^7.4`; remove obsolete Composer plugin and UTF-8 helper dependencies.
- Replace removed global classes/functions, mode/root constants and legacy session handling with Contao/Symfony APIs.
- Update bundle signatures, service configuration, CSRF tokens, backend links, date pickers and DCA callbacks.
- Declare all Auriga table schemas and module/content fields for clean installation and migration.
- Support file UUIDs alongside historic recording paths; keep historic signed broadcast timestamps.
- Use the Contao member-group permission for cover administration and honor unlimited image dimensions.
- Keep obsolete import actions disabled, including the Popwelt backend button.
- Replace legacy stub tests with isolated Contao 5.7 integration tests.

## 1.2.1 — 2026-11-11

- PHP compatibility fixes in modules and templates, including corrected `join()` arguments and handling of nullable values.
- Handle missing songs, broadcasts, adventures and related records without PHP errors.
- Use MusicBrainz and Cover Art Archive for cover previews, album searches and cover selection.
- Validate image downloads and uploads; roll back database changes when saving a cover fails.
- Allow missing or invalid covers to be replaced without deleting other songs' cover mappings.
- Cache cover search results for 24 hours and empty/error results for 10 minutes.
- Escape text and attribute output in templates.
- Disable obsolete database, background music and Popwelt imports while retaining their commented source.
- Add regression tests for search, missing records, cover handling, caching and template output.

### Compatibility and update notes

- Requires Contao `~4.13` and PHP `^7.4 || ^8.0`, matching the PHP constraint of Contao 4.13 itself. The existing PHP constraint needed no change.
- Explicitly requires Symfony Cache `~5.4` alongside Symfony HttpClient `~5.4`.
- Reconcile customized Auriga templates with the updated bundled templates, especially `mod_auriga_song.html5`. Overrides otherwise hide the new cover controls and escaping fixes.
- Cover search cache is stored beneath `var/cache/auriga` and must be writable by the web process.
- Validation: PHP 8.3 syntax checks and offline regression tests using installed Symfony 6.4 libraries. Full Contao 4.13/PHP 8.2 integration testing remains pending.
