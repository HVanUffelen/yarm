# Changelog

All notable changes to `yarm/yarm` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.8.72] - 2026-12-15

- Replace the Laravel TCPDF wrapper and TCPDF 6 with direct TCPDF 7
  integration for PDF exports.
- Include the generated fonts used by PDF exports so Composer installations
  can render citations without a separate font build step.

## [0.8.71] - 2026-12-15

- Resolve legacy ONB import profile keys, overrides, and editorial reviews.
- Start Standard citations with the title when no personal author is credited.
  Keep corporate contributors separate from the APA and MLA author position
  for edited volumes.
- Support import profiles that keep contributor-only MARC 710 entries out of
  the Corporate role.

## [0.8.70] - 2026-12-09

- Preserve textual edition statements in notes instead of inserting them into
  the numeric edition column, retaining valid small-integer edition numbers.

- Allow import extensions to normalize legacy technical notes before Markdown
  display and importer-note removal, keeping standalone behavior unchanged.

- Persist the trusted enabled flag when registering a new Guest account even
  when the installation User model excludes it from mass assignment, and send
  unverified browser registrations directly to the email-verification notice.
  Disabled-account login checks and Guest approval requirements are unchanged.

- Use resized cover URLs for anonymous citation rendering and omit public cover
  image elements for records that are not Checked, matching thumbnail access
  rules while preserving restricted originals and internal record access.

- Accept identified GND royal persons alongside differentiated persons, rechecking
  obsolete cached non-person negatives without invalidating successful lookups.
- Store oversized GND-linked Wikidata supplements losslessly in bounded,
  checksum-verified compressed note blocks; expand them for existing person
  display/edit consumers while retaining history and the information-field limit.

## [0.8.69] - 2026-12-07

- Let authority extensions verify active SQL accounting/retry storage during
  setup, retaining standalone JSON provisioning and reporting SQL readiness.

- Allow Authority to supply transactional provider-budget storage through an
  optional contract, preserving standalone VIAF and GND JSON fallback behavior.

- Assess automatic import status independently of language-repair execution;
  preserve non-Imported statuses and allow profiles to block promotion when
  source evidence or editorial review is unresolved.
- Preserve MARC related-resource URLs as labelled identifiers without asserting
  that related material is the publication's full text.
- Add a shared MARCXML bulk importer with private streamed source storage,
  indexed cross-record context, bounded background batches, atomic per-record
  receipts, owner-scoped progress/downloads, pause/resume and failed-only retry.
  ANL and DNB retain existing conversion, authority and persistence policies.
  Requires the bulk tracking migration and a `bulk-imports` queue worker;
  non-MARCXML input remains on the existing importer.
- Support installation-owned editorial translation admissions and person
  selections scoped to database, profile and source record. Person selections
  require unchanged candidate fingerprints; receipts retain the review reason
  without merging people or weakening default ambiguity checks.
- Render background import error summaries with readable line breaks while
  escaping HTML; support both legacy break tags and plain-text newlines.
- Escape literal angle-bracket qualifiers in MARC contributor credits appended
  to notes, including non-sorting particles and historical publisher qualifiers.
- Preserve historical ordinal name qualifiers such as `Jean <V., Grande
  Chartreuse, Prior>` as escaped literal import notes, while retaining HTML
  validation and original archived MARC. Include local person IDs in authority
  conflict diagnostics to support editorial resolution without guessing.
- Leave the single original-language field unresolved when the import supplies
  multiple original languages, retain a review remark, and prevent later source
  hints from silently selecting one of them.
- Accept a comma after `Anno` and bounded historical additive `IIII` at the
  units position in Roman publication dates, preserving the printed wording.
- Resolve imported people by supplied authority identifiers before exact names;
  preserve existing spellings and stop ambiguous/conflicting local identity
  matches for editorial review instead of selecting the first person.
- Record an editorial import remark when an explicit target/original language
  value cannot be resolved, preserving the value without guessing a language
  or adding vocabulary entries.
- Parse historical `Jm Jar`/`Im Jahr` prefixes on canonical Roman publication
  dates. Separate direct VIAF authority URLs from imported contributor names
  and retain their identifiers even when authority enrichment is disabled.
- Add controlled Oromo (`orm`/`om`) language resolution so explicit MARC language
  codes can create the missing hidden language vocabulary entry during import.
- Normalize unbracketed closed publication-year ranges to their first year,
  retaining the range in comments. Recognize explicit Latin translation notes,
  use record-level MARC fields for language hints, and expose the
  `import.metadata-repair-config` filter for source-specific scope restrictions.
- Parse canonical Roman publication years (retaining their printed form in
  year comments) and collapse identical display places across repeated imprints
  while preserving distinct publication agents.
- Resolve the first exact imported language name/code before fuzzy fallback,
  preventing joined MARC lists such as Slovenian; English becoming Slovak.
- Emit each MARC 264 publisher/agent once when several places precede it,
  preserving distinct publisher groups and all publication places.
- Retain publication places and publishers when no date is supplied. Map
  supplementary-text writers to contributors rather than preface/postface,
  and preserve librettist/lyricist credits under the existing Text role.
  Correct the imported text-writer field to the persisted `txtwriter` role.
- Return HTTP 401 for expired HTML AJAX sessions instead of a login redirect.
  Citation detail panels redirect expired admin sessions to the login page,
  never insert a complete login document, and carry extension-provided public
  session context for safe embedded-session recovery.

- Add opt-in `YARM_PUBLIC_COVER_MIN_AGE_YEARS` for publication-age-qualified
  public thumbnails. Empty/invalid settings and unknown years deny this path;
  original cover downloads stay restricted. Respect internal-only cover markers.

- Allow explicit extension-owned exceptions to public cover selection and image
  delivery, retaining record access checks and denying ordinary cover downloads.

- Keep all cover images in restricted administration: exclude them from public
  citation/file lists and deny public thumbnails and registered cover image URLs,
  regardless of licence. Preserve internal access and stored copyright labels.

- Hide restricted or unlicensed cover images from public citation selection and
  thumbnail responses, while preserving authorized internal access.

- Preserve spaced numeric ranges when separating imported notes, and recognize
  the converter's semicolon-delimited contents label as a separate note boundary.

- Keep committed import finalization running when a VIAF retry backlog cannot
  be written after commit; log the missing retry task without claiming it was queued.
- Store one contributor link per resolved person and role when MARC repeats
  a person in main and added entries; retain authority data and other roles.

- Allow import extensions to skip records while retaining source positions and safe progress reference IDs.
- Store the first year of a closed bracketed date range while retaining the complete unbracketed range in year comments.

## [0.8.68] - 2026-11-26

- Delegate project keyword derivation to extensions, retaining generic profile
  rules. Use the generic translation-group service internally and preserve the
  old public wrapper for compatibility.
- Require the coordinated Catalog Import 0.8.7 adapter wherever legacy project
  keyword derivation is needed. Composer rejects Catalog Import versions below
  0.8.7. No existing records or evidence are rewritten.

## [0.8.67] - 2026-11-26

- Apply configured login and record permissions consistently to browser reads,
  person writes, group actions, identifier saves, copies and duplicate merges.
  Shared-person edits require access to every linked record. Group mutations
  require POST; interactive VIAF endpoints require a writer and are throttled.
- Escape stored and reflected output while preserving bounded search formatting
  and plain message line breaks. Prevent request headers entering redirect URLs,
  enforce API search scope and HTML validation, and restrict email search to admins.
- Preserve complete LF/CRLF/CR import record segmentation and propagate failed
  relation saves. Imported note-image inspection performs no remote requests.
- Pace bulk VIAF requests, honor Retry-After on HTTP 429 and stop without partial
  form submission when throttling persists. Live-provider testing remains pending.
- Remove the account-owned icon kit, retain pinned Font Awesome Free resources,
  and label static/dynamic admin actions, with translations in all catalogues.
- Correct fresh-install file-list role permission, standalone test fixtures and
  home-link fallback; retain existing installation-owned role customizations.
- Neutralize sample metadata, retain third-party attribution and enforce LF
  text policy. Include updated configuration, API and GND setup documentation.

## [0.8.66] - 2026-11-24

- Keep managed importer JSON and MARC XML out of the editable Notes textarea.
  Show readable import decisions and source identity in expandable read-only
  sections, with original MARC XML and technical JSON collapsed separately.
- Preserve existing managed evidence blocks byte for byte when bibliographic
  notes are changed or cleared. The editor submits notes_manual_only=1;
  legacy full-notes clients retain their existing behavior.
- Refuse injected managed markers in manual notes and preserve malformed stored
  evidence when other reference fields are saved. No migration or data cleanup
  is required; existing imported references benefit from the new presentation.

## [0.8.65] - 2026-11-24

- Fill empty VIAF, Wikidata, ISNI and ORCID person fields from unambiguous GND
  links, retaining inherited provenance in Information and preserving existing
  IDs. Compatible LOD 0.4.6 excludes inherited values from public sameAs; Composer
  prevents installation alongside older LOD releases.
- Return saved display fields in GND-first enrichment results. Correct manual
  VIAF website links and URL-encode names in single/multiple-result workflows.
- Preserve protected MARC evidence during full reference classification, fixing
  ANL manuscript and material types. Retain printed publication date ranges in
  year comments without inventing an exact year or overflowing the year column.
- Count failed batch writes separately, retain partial success and failed source
  records for retry, and exclude updated records from the new-import count.
- Existing imported people and reference types are not changed by installation.
  Apply the bounded, backed-up repair separately after compatible deployment.

## [0.8.64] - 2026-11-23

- Supplement successful GND enrichment through the exact GND-supplied Wikidata
  item, using bounded cached human-item retrieval without name search or VIAF
  requests. Fill missing dates, gender and image; append Wikipedia display links.
- Preserve GND and existing editorial values. Retain descriptions, source
  revision, differences and citizenship/occupation claim evidence in attributed
  Information. Reject ambiguous/conflicting identities and honor provider pauses;
  optional Wikidata failures do not undo successful GND enrichment.
- Use GND-supplied Wikipedia links and Commons depictions, preserving image
  creator/credit/license metadata and country associations in readable Information.
  Geographic codes do not imply nationality; inherited IDs do not enter sameAs.
- Normalize unambiguous GND IDs before authority storage and after successful
  lookup, retaining repair evidence. Reject disagreeing composite IDs and retain
  existing images/notes/links. Guard Information capacity against partial updates.

## [0.8.63] - 2026-11-23

- Validate import uploads before reading temporary content in synchronous and
  background workflows. Report upload-size, partial-transfer and temporary-storage
  failures as field validation errors instead of an unhandled missing-file error.
- Preserve pasted-input handling; reject failed uploads before conversion,
  persistence or background-run creation. Web requests redirect with file errors;
  JSON requests return HTTP 422. Server upload limits remain installation-owned.

## [0.8.62] - 2026-11-23

- Add `yarm:configure-gnd on|off|keep` and `yarm:prepare-gnd --check` for
  shared request-ledger and local retry-backlog setup. Create missing directories
  and verify access as the application user without resetting request history.
- Integrate `yarm:install --gnd=on|off`; preserve the existing choice by default.
  Reuse the Laravel scheduler across VIAF/GND and require explicit external
  scheduling for Docker/Windows. Keep cron and environment backups separate.
- Back up selected environment settings privately and save GND opt-in only after
  provisioning and scheduler success. Reject duplicate settings and GND paths
  that alias VIAF state; share provisioning machinery without sharing histories.

- On native Windows, `yarm:install` publishes `yarm-windows-tasks.ps1`, which
  creates Windows Task Scheduler tasks for the queue worker and Laravel's
  scheduler. It replaces a running worker only after its current job has
  finished, and never touches a task with the same name that belongs to
  another application. `yarm:install` and `yarm:configure-viaf` point to it
  instead of printing a Linux cron line or the systemd template hint.
- The `yarm:install` background-import reminder now mentions
  `YARM_BACKGROUND_IMPORTS=true`.

## [0.8.61] - 2026-11-23

- Add opt-in GND-first person enrichment for shared catalogue import workflows,
  with persistent caching, shared request throttling, provider backoff and a
  durable database-scoped retry backlog. Add `yarm:retry-gnd` and bounded scheduling.
- Fill missing person values while retaining conflicts, occupations, biographies
  and attributed inherited links without spending VIAF quota on successful GND
  lookups. Preserve VIAF fallback for people without GND identifiers.
- Add sourced editorial biographical notes and readable person information views.
  Protect managed information during all editor saves, including legacy forms.
  Keep person cards collapsed until selected; group biographical information,
  personal details, alternative names and authority links in the citation popup.
- Preserve managed MARC evidence during bibliographic note segmentation so raw
  source JSON remains in collapsed import details. Retain source XML checksums.
- Require compatible LOD 0.4.5 and Admin Names 0.3.8 when those packages are
  installed. GND-first remains disabled by default; no new database columns.

## [0.8.60] - 2026-11-22

- Escape stored bibliographic fields in citations and details, keep unsafe links
  inert, and render notes through the safe Markdown converter.
- Preserve list separators around escaped entities without changing source data.
- Bound thumbnail reads to 8 MB and dimensions to 16 million pixels before GD.

## [0.8.59] - 2026-11-22

- Keep pagination on filtered All Ref Names and Unchecked Ref Names lists in
  AJAX mode even when no hidden page input is present. Preserve ordinary
  navigation on unrelated and review pages.
- Encode AJAX search parameters so ampersands and other special characters remain
  part of the search value. Parse pagination links with URL.searchParams.
- Rebuild the production browser bundle and add pagination-handler regressions.

## [0.8.58] - 2026-11-22

- Render edited authority-name preview fields as literal text instead of HTML.
- Construct preview links and images through DOM APIs and allow HTTP/HTTPS URLs
  only, rejecting active schemes, credentials, controls and backslashes.
- Rebuild the production browser bundle and include URL-guard regression checks.

## [0.8.57] - 2026-11-22

- Preserve Eloquent collection behavior when filtering related citation rows,
  fixing empty/erroring adaptation and other related lists whose views eager-load
  relationships. Keep read-visibility filtering unchanged.

## [0.8.56] - 2026-11-21

- Scope citation relationship indicators to readable linked records, including
  keyword and anthology matches. Bind preloaded flags to the current visibility
  rules so changed viewer/group restrictions cannot reuse broader cached flags;
  keep fallback checks scoped and ignore legacy unscoped flags.

## [0.8.55] - 2026-11-21

- Apply search read visibility to record detail and related citation endpoints.
  Reject unavailable source records before preparing links or related content,
  filter related primary/secondary/translation/adaptation/chapter records, and
  scope author-keyword matches before preview limits. Preserve cross-owner
  author/editor reads and existing editing permissions.

## [0.8.54] - 2026-11-21

- Apply search read visibility independently of editing ownership before rows,
  counts and exports are loaded. Enforce Checked status for website users,
  exclude Denied records for non-admins, and recheck session group restrictions
  for exact-ID searches, AJAX/full-text results and selected/stored exports.
  Preserve cross-owner author/editor searches and optional own-record filters.

## [0.8.53] - 2026-11-18

- Restrict anonymous remote probes and PDF reads to vetted public HTTP(S)
  addresses, pin DNS results, validate every redirect and bound response sizes.
- Sanitize document HTML and stage only approved bounded raster images before
  PDF/Word/ODT/HTML rendering, preventing implicit URL and private-file reads.

## [0.8.52] - 2026-11-18

- Sanitize author-derived upload filename components, validate storage destinations
  before upload writes, and preflight ZIP members with path/type/count/size limits.
  Read ZIP header XML directly instead of extracting the archive to a shared temp
  directory. Retain legacy generated-cache directories rather than deleting them
  from shelf metadata. Require coordinated Bookshelf, TEI and Phaidra fixes when
  those optional packages are installed.

- Authorize stored-file downloads and image previews against their owning record's
  existing ownership/group/publication access rules and session group restriction.
  Reject unregistered/orphaned downloads and prevent note links from exposing a
  registered file on an inaccessible record. Preserve visible note attachments.
- Validate image/thumbnail paths before storage access, serve only raster image
  MIME types through full-image previews, and disable browser caching of protected
  file responses. Keep download permission and Website license/cover checks.

## [0.8.51] - 2026-11-18

- Recheck enabled account status on browser requests and invalidate disabled
  users' existing sessions before controllers or relation loading run.
- Restrict non-admin administrative edit requests to the current user's options;
  validate selectors before model selection and return 404 for missing settings.
- Upgrade bundled/scaffold Axios to ^1.21.1 and Lodash to ^4.18.1, remove the
  unused Vue 2 template compiler and refresh compatible transitive dependencies.
  Keep Webpack on the Mix-compatible ~5.105.4 series; newer Webpack internals
  break Mix 6's progress and output plugins. Rebuild bundled browser assets.
- Ship a reviewed frontend dependency policy for fleet synchronization before
  rebuilding installation-owned application assets.

## [0.8.50] - 2026-11-17

- Resolve optional XML-header templates through the extension registry instead
  of reading TEI package settings in Core. Preserve source bytes when no provider
  supplies a usable template; require TEI >=0.4.3 when installed for its
  header-template hook (TEI remains optional).

- Require Laravel 12.71 or newer in the 12.x series, which includes the
  concurrency task-output security fix. Update the edition-validation regression
  fixture to use an authorized caller under the reference-creation policy.

- Write bibliographic strings as literal text in Excel exports, preventing
  formula injection while preserving leading zeros, Unicode and native numeric,
  boolean and null cell values.

- Require admin permission before general administrative AJAX table fetches,
  preventing non-admin users from listing accounts and email addresses. Validate
  table selectors and preserve dedicated name-review and extension fetch paths.

- Reject traversal, absolute paths, backslashes and malformed download names
  before joining the upload directory, preventing access to sibling files on
  shared storage disks. Preserve nested upload names and Website download checks.

- Prevent server-side requests during note validation. Inspect Markdown image
  destinations locally, rejecting external origins and unsafe schemes while
  preserving relative and same-origin images, reference syntax and text links.
- Require authentication on browser reference creation and enforce `create-ref`
  before validation for browser and direct extension creation calls.

## [0.8.49] - 2026-11-12

- Omit retired Phaidra readiness/status/error columns from fresh Core file
  tables. Existing tables remain untouched; populated installations retain
  the package's explicit audited cleanup workflow.

## [0.8.48] - 2026-11-12

- Share final PDF/Word/ODT/HTML output through Core DocumentWritingService for
  bibliographic exports and Bookshelf file conversion. Preserve citation HTML
  metadata, browser/download headers and importer-note filtering; isolate PDF
  writer state per output. Keep Excel and structured exports independent.

- Remove the file-conversion route, EPUB service and file-only ExportController
  methods now owned by Bookshelf. Retain bibliographic exports, their shared
  writers and generic file/extension APIs. Require Bookshelf >=0.4.0 when installed
  to prevent incompatible mixed ownership; Core does not require Bookshelf.

## [0.8.47] - 2026-11-11

- Build self-contained EPUB exports with local PNG/JPEG/GIF media, correct cover
  filename case, manifest references and per-export metadata. Use unique private
  temporary files and an uncompressed first mimetype entry. Retain source/template
  bytes; fail explicitly for missing/external/unsupported images.

- Return a normal conversion error for failed/missing archive conversion handlers
  instead of destructuring invalid results. Serve EPUB as application/epub+zip.
  Add document-writer regressions for TEI text and back-matter preservation.

## [0.8.46] - 2026-11-10

- Generate TEI availability and embedded MODS use/reproduction rights from the
  selected file's current licence (link, or name when no link exists), replacing
  stale stylesheet defaults. Missing licence records stop generation. Reference
  metadata remains current; decode rendered citation entities before XML escaping.
- Preserve existing revision history, profile information and encoding/application
  evidence when replacing a TEI header. Conflicting template history stops the
  replacement instead of silently losing evidence. Article text is unchanged.
- Add namespace-aware header equivalence for audit consumers: prefix and
  indentation differences do not imply changed metadata. No bulk rewrite,
  repository requests, migrations or automatic licence changes are performed.

## [0.8.45] - 2026-11-10

- Refresh the TEI flag from the selected stored XML when editing existing file
  metadata; leave a missing file's flag unchanged. With TEI enabled and a usable
  header template, adapt the header to current reference metadata and the selected
  file licence. Preserve text, front/back matter and attributes. Disabled TEI or
  missing/empty templates leave the original bytes and header unchanged.
- Honor `tei.header_template` and historical Includes/includes template paths.
  XML-escape scalar header values and replace the parsed header instead of
  reconstructing the document around a literal body tag. Reject invalid XML or
  replacement headers before writing. No bulk rewrite or repository update occurs.

## [0.8.44] - 2026-11-10

- Read only the selected stored XML file when checking or replacing its TEI
  header, avoiding an accidental full files-table query and memory exhaustion.
  Preserve XML and ZIP contents when no replacement TEI header template exists.

## [0.8.43] - 2026-11-08

- Add a generic public file API projection filter so optional extensions own
  their compatibility fields without Core querying repository-specific columns.

- Add generic transactional file-form saving/saved extension hooks; delegate
  editor-specific repository readiness persistence to the owning extension.
- Add generic input-save hooks for API/import file creation and an extension
  authorization filter for Website file downloads, defaulting to denial.
  Keep API licence validation failures as HTTP 422.

## [0.8.42] - 2026-11-07

- Preserve volume and issue designations in MODS without invented vol./no.
  captions; omit empty or --- volume/issue details, including series volume.
  Keep page values unchanged. The shared fix covers regular/API MODS exports
  and Phaidra file metadata; existing objects and saved plans are not modified.

## [0.8.41] - 2026-11-05

- Share completed VIAF-check receipts across automatic imports, bulk name tools
  and deferred retries, bound to the stored person and exact VIAF cluster ID.
  Valid sparse responses count as completed even without additional identifiers.
  Reuse matching receipts before quota access without changing name fields or
  creating repeat tasks. Existing known clusters are checked directly once.
- Persist completion only with saved enrichment; dry runs, failed saves,
  ambiguous/mismatched responses and quota deferrals do not mark completion.
  Keep task-specific retry recovery receipts and retire already completed pending
  tasks without provider requests. No new table, migration or historical backfill.
- Support an explicit optional refresh argument on shared enrichment methods.
  Retain refresh intent in deferred tasks while enforcing existing quota,
  manual-capacity reserves and conflict/stale protection. Manual modal lookups
  continue to refresh explicitly.

## [0.8.40] - 2026-11-05

- Reserve shared VIAF capacity for manual name lookups. Automatic name imports,
  bulk synchronization and deferred retries stop with 200 daily and 1,000
  rolling-30-day requests remaining by default. Enforce the reserve atomically
  for each outgoing automatic request, preserving the existing ledger and
  pending tasks. Configure the reserve with YARM_VIAF_MANUAL_DAILY_RESERVE and
  YARM_VIAF_MANUAL_ROLLING_RESERVE. Manual lookups still respect total limits
  and provider pauses. Quota status includes separate background retry details.
- Explain blocked manual VIAF searches and cluster lookups in the names modal,
  showing retry times in the browser's timezone and clarifying that requests
  are not queued. Return HTTP 429 with Retry-After for deferrals, HTTP 403 for
  disabled lookups and sanitized HTTP 503 for ledger failures. Preserve successful
  payloads and existing form values on failure. Expired provider-pause reasons
  no longer mask the active daily or rolling limit.

## [0.8.39] - 2026-11-05

- Export reference updated_at as ISO-8601 modified_date, MODS
  recordInfo/recordChangeDate and a source-modification note independently of
  ordinary notes. Reference, file and API exports share the same source value.
- Omit unknown dates instead of inventing export-time timestamps. Keep technical
  source-modification notes out of reimported bibliographic notes.

## [0.8.38] - 2026-11-05

- Suppress language-only Translation of MODS blocks for explicitly secondary
  records without original title/year/publisher/place evidence. Preserve target
  language, host publication and explicit original-publication metadata.
- Export explicit primary/secondary classification as a local classification
  note. Omit empty title/date/publisher/place fields from partial original
  related items. These corrections apply to reference, file and API exports
  and the Phaidra formatter using the shared Core export path.

## [0.8.37] - 2026-11-05

- Show admin-table disable/delete failures for standard Laravel JSON errors,
  expired sessions, connection failures and non-JSON server responses. Keep the
  dialog open and allow retrying; send an explicit CSRF header, prevent duplicate
  submissions, and remove the danger colour after successfully disabling a user.
  The publication-specific cause still requires its failed request/log evidence.

### MODS export rights and identity

- Omit use/reproduction rights for reference-only exports instead of inventing
  All rights reserved. File-specific controller and API exports share exact
  file/reference validation and use the selected file's recorded licence.
- Emit correctly cased accessCondition only for a nonempty rights value. Use
  YARM_<reference-id> for Core reference exports and YARM_<reference-id>_<file-id>
  for Core file exports, fixing the old Id/id mismatch without using filenames.
  The Phaidra extension keeps its separate DLBT-prefixed file identity policy.
- Reject missing file licences and mismatched file/reference selections with
  validation errors rather than defaulting rights or mixing record identities.

## [0.8.36] - 2026-11-01

- Keep the recent background-import list bounded in memory by fetching summary
  fields only, excluding uploaded source files and record payloads. Preserve
  stored import evidence, status alerts and owner-scoped history access.

## [0.8.35] - 2026-10-28

- Hide retained importer classification-review reminders from active alerts after
  an editor marks a record Checked, alongside completed language-review reminders.
  Secondary records need no primary/literature flag. Preserve stored assessments,
  bibliographic notes, unrelated warnings and existing export behavior.

## [0.8.34] - 2026-10-28

- Use YARM_VIAF_ENABLED as one switch for both VIAF interface controls and
  actual lookups/retries. When absent, retain YARM_VIAF as a legacy fallback;
  explicit new settings take precedence. Existing published configuration files
  remain supported without replacement, and installer choices stay synchronized.
- Recognize legacy VIAF installation choices and remove the duplicate switch
  from the new-install environment example. No migration or LOD release required.

## [0.8.33] - 2026-10-28

- Offer optional VIAF lookups during fresh installation and through
  yarm:configure-viaf on/off. Enabling prepares ledger access and creates or
  reuses an application scheduler, preserving other jobs and backing up changes.
  Support external schedulers for containers and Windows; preserve upgrade choices.
- Provision/check ledger access as the actual PHP user, including atomic
  replacement. Preserve existing quota files and permissions; never reset quota.
  Fresh standalone installations use application storage; fleet deployment can
  explicitly retain one shared host ledger. Add yarm:prepare-viaf --check.
- Honor VIAF opt-out in request transport, name enrichment and automatic retries.
- Require coordinated LOD 0.3.27 or newer when that optional extension is installed,
  so disabled requests never become false provider observations.

## [0.8.32] - 2026-10-28

- Guard Laravel HTTP requests to VIAF with a shared, atomically locked request
  ledger: 800 attempts per UTC day, 9,000 per rolling 30 days, provider quota
  reserves and persistent Retry-After pauses. Ledger failures fail closed.
- Retain quota-deferred contributor enrichment in a deduplicated per-application
  backlog, allowing imports to continue. Add scheduled yarm:retry-viaf retries
  that fill missing authority IDs without overwriting existing values or review
  flags; ambiguous, conflicting and edited names remain reviewable outcomes.
- Provision the shared writable ledger directory and the application scheduler
  when deploying this feature. Core requires no LOD dependency; coordinate LOD's
  local-deferral accounting update when that extension is installed.
- Prevent installation alongside LOD versions older than 0.3.26; LOD remains
  optional. No database migration is required.

## [0.8.31] - 2026-10-27

- Show readable Unicode and formatted import JSON in regular-editor and
  duplicate-checker note fields. Preserve decoded evidence, literal backslashes,
  protected block markers and existing export filtering. Invalid JSON stays intact.
- Coordinate with Catalog Import 0.7.5 to display appended import-information
  packets separately on saved references, including translations.

## [0.8.30] - 2026-10-27

- Add the optional import.classification extension filter and preserve structured source classification evidence during import.
- Preserve explicitly supplied genres while classification requires review. Confirmed secondary chapters and journal articles retain the Essays default.

## [0.8.29] - 2026-10-27

- Hide historical structured catalog language-review warning lines for references
  marked Checked, while retaining original import evidence in expandable details.
  Imported and Auto-checked records retain pending warnings; reopening a reference
  restores the language warning. Other warning categories remain visible.
- Pass reference status into fallback detail-note rendering. No language fields,
  source notes, stored assessments or LOD evidence are rewritten.

## [0.8.28] - 2026-10-27

- Preserve machine-readable YARM import evidence blocks byte-for-byte through
  descriptive note cleanup. JSON newline escapes and archived MARC indentation
  remain intact; restore blocks before HTML validation so validation is retained.
- Cover MARC conversion, Core note cleanup, catalog consolidation, LOD evidence
  reading and original-record checksum verification in one regression path.
- Existing records are not rewritten. Archives already changed by earlier note
  cleanup require verification against the original source or a fresh import.

## [0.8.27] - 2026-10-27

- Require primary/secondary classification review for record-aware imports with
  explicit translation evidence and no explicit primarytxt choice. Suppress the
  inferred Essays genre, retain review provenance, and preserve explicit choices.

## [0.8.26] - 2026-10-26

- Use Webpage as the seeded web type and accept existing Website type names in import resolution, container fallback and citation formatting, without renaming installed reference data.

- Add a search-only Unknown / not specified option for source and target language. Match null, zero and existing Unknown reference values, support negative criteria, and preserve following search conditions without inserting a language row.

- Respect the import.keyword-resolve handler's true (handled without attachment) result in keyword creation and update resolution, allowing catalog profiles to defer untranslated subjects without Core recreating them.

- Expose import.language-repair-config for profile-owned record-aware field policy before language repair, including when optional detection is disabled. Enforce keyword_import in direct keyword saving and update-existing keyword resolution.

- Allow source-owned extensions to resolve imported keywords through import.keyword-resolve before standard resolution, in create and update-existing paths. Preserve default behavior when no extension handles the term.

- Expose an import.record-notes action before reference lifecycle synchronization so catalog profiles can consolidate expandable import evidence. Preserve structured import information during permanent note cleanup while excluding it from exports; allow source-citation readers to resolve nested evidence. Display unresolved warnings without flagging successful imports as errors.

- Expose keyword derivation evidence after transaction commit and a records-processed hook for source-owned post-import reports.

- Support source-profile keyword derivation rules with exact normalized prefix/value matching, retaining existing keyword derivations.

- Allow source profiles to configure additional exact keywords that derive DLSEK, retaining existing keyword derivation behavior.

- Expose source-aware MARC preprocessing to extensions before MARC-to-MODS conversion; leave existing conversion unchanged when no filter applies.

- Fix Auto-checked review pagination by allowing native navigation and correctly closing its selection form.

- Support profile-configured website container fallback to title or URL before
  calculating the import hash, preserving existing container titles.

- Preserve raw MARC publication-language evidence and delegate explicitly configured publication-language review to extensions before applying legacy language heuristics.

## [0.8.25] - 2026-10-25

- Respect source-profile `enabled_for_import` flags in the Core form, foreground
  submissions and shared background workflow, while retaining mappings for other
  consumers. Disabled source policy is owned by the source-profile package.

- Explain PDF uploads immediately in the Core import form, with a direct link to
  iConTxt when available. Suppress the empty-source confirmation and disable Core
  submission for PDFs; restore standard importing when another file is selected.

- Strip VIAF source namespace separators from enriched authority identifiers,
  preventing malformed GND values such as `|118540645` from being stored.

- Fix Group search criteria throwing a collection-property error. Preserve
  following criteria, match enabled user groups, and correctly exclude records
  with multiple group memberships for negative Group searches.

## [0.8.24] - 2026-10-20

- Suppress the Unknown source-language display placeholder in MODS datasets so
  missing languages do not create spurious Translation of related items.

- Scope semantic reference-data ID maps and reference-data lists to the active
  database connection, endpoint, database and table prefix. Database switches
  no longer reuse another installation's IDs. Targeted invalidation clears
  current-database entries and retires legacy keys without flushing unrelated
  caches or another database's scoped entries.

- Preserve MARC 510 fields as ordered source-citation metadata and optionally
  retain labelled related citations/reviews in notes through source profiles.
  Versioned note payloads retain record provenance, indicators and all repeated
  subfields for future explicit dataset creation/linking; no automatic records
  or relationships are inferred, and importer-note cleanup retains the evidence.

- Support profile-scoped MARC classification review and exact-record reviewed
  type corrections guarded by expected source values. Allow profiles to exclude
  ambiguous media from default genres and block automatic status promotion
  while a classification-review note remains. Profiles without these settings
  keep their existing behavior.

- Convert HTML break markers in imported MODS notes (including MARC-derived
  notes) into newlines before legacy text conversion can turn them into -br>.

- Preserve MARC 340$a values as import metadata and apply source-profile
  `marc_340_type_map` rules before reference preparation. Reject conflicting
  mapped types and missing configured local types instead of falling back
  silently. Unconfigured profiles retain their existing type behavior.

- Sort reference-form language options by their localized display labels while
  preserving language IDs. Respect submitted group membership on interactive
  updates instead of silently restoring the user's preselected create group.
  Disambiguate colliding localized language labels with stored names and codes.

- Generalize country lookup as PlaceCountryResolver for places, exact names and
  reference publication contexts. Return resolved/missing/ambiguous status,
  country evidence, reasons, lookup basis, matched place IDs and component results.
  Import grouping uses only resolved results. Preserve PublicationCountryResolver
  and the original extension hook as compatibility adapters.

- Extend importer translation-group mappings with `publication_countries` rules
  and `publication_country_fallback`. Resolve publication countries through linked
  YARM places or unambiguous exact place-table matches, with an optional extension
  hook for country normalization. No city lists or original-publication places are
  used. Existing wildcard and target-language groups remain additive.

## [0.8.23] - 2026-10-16

- Omit empty MODS Translation of related items when original-publication fields
  and source language contain no nonblank values.
- Correct the original-publication publisher and place mappings in MODS export.

- Extract read-only bibliographic name and keyword-translation candidate lookups
  for reuse by ServiceTools transfer planning. Importer persistence and enrichment
  stay separate. Keyword alias lookups treat SQL wildcard characters literally.

- Preserve successful bibliographic import results when LOD synchronization is
  pending. Optional extension synchronization results add pending reference IDs
  to import results and show “Record imported; LOD synchronization pending.”
  without counting committed records as failed. Installations without LOD keep
  their existing behavior; no LOD dependency is introduced.

## [0.8.22] - 2026-10-15

### Fixed

- Redirect successfully logged-in users with unverified email directly to the
  verification page, where they can request another verification email.

## [0.8.21] - 2026-10-15

### Fixed

- Require browser authentication on the legacy web custom-export URL and
  redirect authenticated requests to `/api/buildCustomExport`, preserving query
  parameters and applying the canonical API's export and record-access checks.

- Exclude internal importer diagnostics from create, PUT, PATCH, batch-update,
  batch-patch and search reference responses through the shared API response
  formatter. Preserve ordinary Markdown/bibliographic notes and stored diagnostics.

- Improve bibliographic MODS export/import: preserve explicit subtitles, typed
  bibliographic comments, punctuation, repeated keywords, URLs, DOIs, ISBNs,
  ISSNs and URNs; escape XML text once and keep collection records separate even
  when resource types are absent. Keep internal importer notes excluded.
- Emit YARM bibliographic exports as MODS 3.8 with publication dates in
  `dateIssued`, structured page extents and schema-ordered locations. Stop
  synthesizing alternative titles from comments. Use package-owned conversion
  stylesheets for browser/API exports and imports.

### Compatibility

- YARM MODS exports now declare MODS 3.8 and use structured page extents,
  publication dates and typed comment notes. Consumers must accept these
  corrected bibliographic structures; earlier MODS 3.x input remains supported.
- The legacy web custom-export URL requires browser login even on public sites.
  Integrations should use `/api/buildCustomExport` directly. Public API exports
  remain anonymous and Checked-only when `yarm.login_obligatory=false`.

## [0.8.20] - 2026-10-14

- Omit internal importer notes from GET /api/refs/{id}, preserving ordinary
  bibliographic notes and the original stored data.

## [0.8.19] - 2026-10-14

### Fixed

- Serve HTML exports with the standard text/html content type and UTF-8
  encoding so output=browser renders inline instead of downloading.

## [0.8.18] - 2026-10-14

- Restore Add data form values after validation errors, including invalid
  edition input, repeated names and identifiers, and selected relationships.

- Default missing or invalid statuses to Checked when saving a new record from
  the add form; preserve existing valid status choices and report missing
  Checked reference data instead of saving a statusless record.

## [0.8.17] - 2026-10-13

### Fixed

- Validate numeric editions before browser/API writes, including the existing
  signed SMALLINT range, and return field errors for textual editions. Report
  unexpected record-save exceptions internally without showing SQL details.
- Hide the unsupported Endnote XML export choice and fall back to PDF for an
  old preference selecting it. Preserve the format record and import settings;
  tagged-text Endnote export remains available.
- Match NULL and empty containers consistently in both quick duplicate
  queries, preserving other matching criteria and explicit exclusions.
- Show a clear disabled-account login message only after password validation,
  without authenticating the account. Invalid credentials retain the generic
  failure response; disabled attempts remain subject to login throttling.

- Dispatch sidebar group changes by the submitted group button, including
  legacy empty button values. Validate the group, action, and selection before
  export processing; group submissions never download an export. Export
  submissions ignore shared group controls. Clarify the group and export
  button labels.

- Omit internal importer-note blocks and legacy auto-check failure notes from
  bibliographic exports, including RIS N1, JSON, and MODS/API MODS. Preserve
  ordinary bibliographic notes and the original record's stored notes.

- Enforce required login and email verification before browser search and
  refinement. Redirect unverified users to email verification. Intentionally
  public anonymous searches expose only Checked records, including exact-ID
  shortcuts, and return no records if the Checked status cannot be resolved.
- Ensure the host User model implements Laravel's MustVerifyEmail contract
  during installation, enabling the initial verification email after
  registration. Preserve custom model code, interfaces, and repeated-run
  behavior. Existing installations must separately update their User model;
  installing the package alone does not change installation-owned files.
- Supply safe refinement defaults for empty or incomplete search-session data,
  including missing library, display mode, and criterion/search entries.

## [0.8.16] - 2026-10-12

### Fixed

- Return item-level HTTP 422 for malformed items in valid JSON batch update
  and patch requests, such as `{"refs":[5]}`, retaining the outer HTTP 207
  response and individual results for other items. Invalid batch envelopes
  retain HTTP 400.
- Leave ordinary pagination links, including LOD review pages, to browser
  navigation when the reference AJAX view controls are absent. Avoid sending
  citationFetch_data requests and leaving a permanent spinner on those screens.

## [0.8.15] - 2026-10-10

### Fixed

- Include statusless records in non-admin search and export results while
  retaining Denied exclusions, ownership/group restrictions, and Website
  Checked-only visibility. Apply the same rule to exact-ID search shortcuts.
- Default API-created records with an omitted or null status to the local
  Checked status, matching browser creation. Preserve explicit statuses and
  omitted statuses on updates; existing records are not modified.
- Return HTTP 422 for invalid positive-integer record/file IDs, including batch
  item statuses, missing required creation fields, invalid write values, and
  publication-ready uploads without an enabled licence other than All rights
  reserved. Required
  creation fields and publication licence errors include field-specific
  validation errors. Missing references remain HTTP 404 and permission failures
  remain HTTP 403; mixed batch results retain HTTP 207.

## [0.8.14] - 2026-10-08

### Fixed

- Publish the Sanctum token-table migration during `yarm:install`, preserving
  existing migrations on repeated runs and with `--force`. Database migrations
  remain a separate installation/deployment step.
- Enforce `create-ref`, record ownership/group permissions, export permissions,
  and enabled-user checks across the API. Protect MODS, custom exports, and API
  citation fetching when login is obligatory; optional public output is limited
  to Checked records. Invalid bearer tokens cannot fall back to public access.
- Whitelist public API schema tables and prevent requests from overriding
  reference IDs, owners, or server-managed timestamps. Reject blank titles and
  invalid search/upload inputs with client-error responses.
- Return HTTP 404 for missing references, including batch item responses.
  Preserve batch HTTP 207 with individual item statuses; report internal token
  and batch failures without exposing raw exception or SQL messages.
- Return a strict boolean from internal token renewal checks, extend valid
  tokens from the current time, and reject expired or unavailable tokens.
- Normalize numeric `equal` search operators and support arrays of group IDs.
  Return HTTP 404 for empty API exports and HTTP 422 for unsupported CSV export,
  which remains disabled. PUT continues to preserve omitted scalar fields.

### Added

- HTTP authorization regression tests with real Sanctum tokens, non-standard
  reference-data IDs, and a disposable in-memory database. Cover HTTP/HTTPS
  request schemes, ownership/group restrictions, Guest and disabled accounts,
  optional public access, input validation, missing IDs, and batch statuses.

## [0.8.13] - 2026-10-07

### Changed

- Route browser and batch VIAF requests through the same-origin JSON proxy;
  distinguish failed lookups from no matches and await batch cluster retrieval.
  Accept current VIAF `content`/`nsid` fields and optional gender/ISNI data.
  Existing published JavaScript copies need the reviewed source updates and a
  frontend rebuild; a package update alone does not replace them.

- Repair VIAF cluster and source lookups using the documented `viaf.org` API
  and normalize namespaced JSON keys without altering literal values. Report
  HTTP and malformed-response failures instead of silently returning no match;
  the VIAF proxy returns HTTP 502 on provider failure. Existing successful
  response shapes are preserved. Keep large identifiers exact and report
  abandoned clusters for review instead of silently adopting replacements. API reference:
  https://developer.api.oclc.org/docs/viaf/openapi-external-prod.yaml

- Show a warning when an import creates no new records because records already
  exist, including foreground responses and background result/history displays.
  Successful imports remain distinct from actual failures.
- Remove automatic SQL query/binding/backtrace logging from the published
  `YarmHostAppServiceProvider` stub. Existing published providers need a reviewed
  manual edit to remove that debugging block and unused DB/Log imports; a package
  update alone does not replace installation-owned providers. Preserve their
  unrelated language-path and URL-scheme configuration.

### Removed

- Remove the obsolete `YARM_CORE` and `YARM_CORE_GROUPS` settings from the
  configuration. No current Core code or optional package uses them. Existing
  `.env` entries and published `config/yarm.php` copies can be deleted; they
  have no effect.

## [0.8.12] - 2026-10-03

### Added

- Verify that reference create, update, and merge lifecycle dispatch remains
  operational when no optional extension package subscribes to its actions.
- Add ordered broadcast extension actions for completed reference writes and
  merges, plus a publisher-adjacent form slot for optional authority packages.

### Fixed

- Normalize newly stored email addresses, accept mixed-case login input, and
  reject case-only registration duplicates consistently on SQLite and MySQL.
- Use Laravel's portable case-sensitive `whereLike` queries during import
  duplicate detection so the same checks work on SQLite and MySQL.
- Prefer a unique canonical place-name match over legacy place mappings, and
  refuse ambiguous legacy mappings instead of silently linking the wrong
  geographic authority.
- Clear a selected geographic authority when its place literal is edited,
  target newly created places to the correct translation or original-place
  field, and preserve existing relations when an invalid place ID is posted.
- Make the documented Core browser-asset build resolve its source and locked
  dependencies from their actual package directories.
- Export exactly the references selected by the user.

### Changed

- Allow configured reduced layouts for public views.
- Remove Adminnames and Comments extension settings from Core configuration;
  the owning packages now publish and document those settings.

### Documentation

- Document the PHP GD requirement, configuration settings, supported package
  matrix, installation environments, user workflow, and project support and
  security information.

## [0.8.11] - 2026-09-30

### Changed

- Seed one ISO language row for Dutch (`dut`) and one for Papiamento (`pap`),
  resolve legacy shared `pap` rows deterministically during migration, and
  retain the retired regional labels as resolver aliases.

## [0.8.10] - 2026-09-30

### Fixed

- Resolve languages by full semantic name as well as code, keep `dut`
  deterministic for generic Dutch, and refuse ambiguous shared codes such as
  `pap` instead of silently selecting the last database row.

## [0.8.9] - 2026-09-30

### Changed

- Seed Dutch (Suriname), Papiamento (Aruba), and Papiamentu
  (Curaçao/Bonaire) as distinct language rows even though the regional pairs
  retain shared `dut` and `pap` codes, and align normalized language labels.

### Fixed

- Report search exceptions and show an accurate environment-appropriate error
  instead of labeling every search failure as missing parameters.

### Documentation

- Document the required post-cache ownership repair for root-run deployments
  so PHP-FPM can create runtime file-cache entries without HTTP 500 errors.
- Document coordinated Core-first package upgrades and add a reproducible
  verification record for the semantic reference-data rollout.

## [0.8.8] - 2026-09-29

### Changed

- Add portable semantic defaults for source and target languages, export
  format, view style, and licence through the five `YARM_DEFAULT_*` settings.
- Define semantic names, codes, and slugs as the supported configuration
  contract; numeric reference-data IDs remain internal to each installation.

### Fixed

- Make all Core reference-data seeders additive and idempotent by matching
  existing rows through stable semantic keys without changing local IDs or
  attributes.
- Remove duplicate language codes and genre names from fresh installations,
  and correct the Swedish place entry for Boden.
- Resolve the signed-in user's fallback language and pending guest role by
  semantic key instead of assuming reference-data IDs `20` and `8`.

### Documentation

- Document which reference-data tables require baseline rows, which depend on
  enabled features, and which may be populated locally.
- Add the five `YARM_DEFAULT_*` settings to the configuration guide and
  environment example, and remove the obsolete `YARM_SYS_VERSION` example.
- Add a read-only fleet audit for portable configuration and required
  reference-data rows across the standard publication installations.

## [0.8.7] - 2026-09-29

### Fixed

- Reject imported records whose prepared title is empty, retain their source
  record in the not-imported download, and report them as skipped instead of
  creating incomplete references.

## [0.8.6] - 2026-09-28

### Changed

- Require PHP 8.4 for YARM core and new extension package examples.
- Remove the unused `balping/json-raw-encoder` dependency from core;
  `yarm/visualizations` retains its own requirement.

## [0.8.5] - 2026-09-28

### Fixed

- Ignore empty person rows when web or API reference forms are saved, while
  preserving selected existing people and contiguous role positions.

## [0.8.4] - 2026-09-24

### Changed

- Show the installed `yarm/yarm` Composer release in the application footer
  instead of the obsolete deployment-defined `YARM_SYS_VERSION` label.

## [0.8.3] - 2026-09-24

### Fixed

- Preserve the originating list page in the detail view's return link and
  continue accepting existing reference URLs that use the legacy `&p` marker.

## [0.8.2] - 2026-09-24

### Fixed

- Generate reference detail and edit links with a normal page query parameter
  instead of appending the legacy `&p` marker to the route identifier.

## [0.8.1] - 2026-09-24

### Fixed

- Isolate database compatibility coverage from host-specific role metadata.

## [0.8.0] - 2026-09-24

### Added

- Support fresh SQLite installations of YARM core alongside MySQL 8.4.
- Add a database compatibility layer and cross-database feature coverage for
  name matching, author sorting, duplicate detection, and admin schema
  metadata.

### Changed

- Use portable schema inspection in administrative table management.
- Keep MySQL prefix and full-text indexes while creating compatible ordinary
  indexes for SQLite.
- Give seeded user roles an explicit enabled default on both databases.

## [0.7.1] - 2026-09-24

### Fixed

- Return a failing exit status when an underlying installer publisher fails,
  so deployment scripts using `set -e` stop after a partial installation.

## [0.7.0] - 2026-09-24

### Added

- Add `yarm:assets` to force-refresh core and installed extension assets through
  package-owned asset publisher registrations.

### Changed

- Separate installer publishers from force-safe asset publishers in the
  extension registry; the legacy `publisher()` API remains an installer alias.

## [0.6.4] - 2026-09-23

### Fixed

- Remove obsolete public asset publisher paths so production publishing no
  longer fails after file icons and optional-package assets moved out of core.

## [0.6.3] - 2026-09-23

### Changed

- Rebuilt the browser JavaScript and CSS from package-owned source with a
  reproducible locked production build and preserved bundle license notices.
- Removed historical optional-package modules, workstation paths, unused
  Webpack chunks, file icons, and visualization assets from the core publish
  tree.
- Moved ECharts assets to `yarm/visualizations` and Saxon/TEI stylesheets to
  `yarm/tei`.
- Removed the visualization-specific configuration check and navigation menu
  from core; the visualization package now registers that menu.

### Added

- Documented the licenses and attribution for the retained browser bundle,
  Nunito fonts, and MARC/MODS conversion stylesheet.

## [0.6.2] - 2026-09-23

- Remove fixed repository object URLs from the bundled conversion templates;
  source record URLs are preserved when present.

## [0.6.1] - 2026-09-23

- Replace institution-specific identity and administrator defaults with neutral,
  optional environment configuration.
- Move PHAIDRA and analysis-service endpoints to their owning packages.
- Remove package-owned translations, styling, and a malformed legacy route from
  core.
- Replace named local and production deployments in tests and queue-worker
  documentation with portable examples.

## [0.6.0] - 2026-09-23

- Replace remaining iConTxt, Comments, and Service Tools dependencies with neutral extension registry hooks.
- Move iConTxt reference metadata, file visibility, import repair, navigation, detail, and citation behavior into the iConTxt package.
- Let optional packages register reference-related tables for allocation and deletion cleanup.
- Rename the import metadata extension profiles to `translation_candidate` and `metadata_repair`.
- Removing the former core iConTxt helpers and changing the importer profile keys requires a `0.6` compatibility release.

## [0.5.0] - 2026-09-23

### Added

- Added the neutral `ExtensionRegistry` for package capabilities, filters,
  handlers, user relations, Blade view slots, and install publishers.

### Changed

- Removed core references to Bookshelf, PHAIDRA, TEI, and Admin Names classes
  and configuration.
- Moved optional navigation, citation actions, file controls, sidebar content,
  scripts, and install publishing behind package-registered hooks.
- Removed Bookshelf relations from the core user trait; the Bookshelf package
  now registers its Eloquent relation dynamically.

### Upgrade notes

- Upgrade optional packages that register extension hooks together with
  `yarm/yarm ^0.5.0`.

## [0.4.0] - 2026-09-23

### Added

- Added neutral `SearchIndex` and `LanguageDetector` contracts with safe no-op
  core bindings for installations without a search-index package.

### Changed

- Removed core knowledge of Elasticsearch classes and configuration. Search,
  indexing, indexed citations, and language detection now use core contracts
  implemented by optional packages.
- Moved the Elasticsearch-specific secondary-attachment language repair
  command into `yarm/elasticsearch`.

### Upgrade notes

- Optional packages that previously used `ElasticsearchSupport` must resolve
  `Yarm\Yarm\Contracts\SearchIndex` from Laravel's container.
- Install `yarm/elasticsearch ^0.1.0` when indexed search is required. A
  core-only installation uses the no-op search and language providers.

## [0.3.7] - 2026-09-22

### Changed

- Replaced the remaining named catalog branches in import preparation,
  persistence, duplicate checking, existing-record updates, MARC 035 mapping,
  and authority enrichment with profile-driven extension rules.
- Added `NameAuthorityIdentifierRegistry` so optional packages can register
  VIAF source identifiers without adding source codes to core.
- Catalog profiles can now contribute duplicate-ID patterns, record filters,
  existing-record update policies, series splitting, signature provenance,
  and MARC 035 shelf-location agencies.

## [0.3.6] - 2026-09-22

### Changed

- Moved the Auto-checked catalog-import review workflow to the optional
  `yarm/catalog-import` package; core retains the general selected-record
  deletion action.
- Moved DLBT-specific DBNL delivery, statistics, branding, and deployment
  defaults to the optional `yarm/dlbt` package.

## [0.3.5] - 2026-09-22

### Fixed

- Replaced the remaining Laravel Collective `link_to()` helper in the reference
  details view with native Blade markup.

## [0.3.4] - 2026-09-22

### Added

- Added an import-profile registry and extension contract so optional packages
  can register source-specific catalog behavior without changing core.
- Added safe reference-ID allocation to every Eloquent reference creation path.
- Added centralized cleanup of dependent database relations when a reference is
  deleted.

### Changed

- Moved the BNTL, JMM, NLF, DNB, and UBW profiles out of core and into the
  optional catalog-import package, originally released as
  `yarm/catalog-import-profiles`.
- Require administrators to enable background imports explicitly. The
  background-import option and recent background runs remain hidden while the
  feature is disabled.
- Load MARC transformation stylesheets from the installed package and allow
  MARC conversion without access to remote stylesheet URLs.
- Empty group, keyword, place, and supported API relation submissions now
  remove the corresponding existing links consistently.

### Fixed

- Prevented newly created references from inheriting dangling relations left
  by a previously deleted reference with the same numeric ID.
- Replaced the direct iConTxt import-error deletion path with the complete
  reference cleanup workflow.

### Upgrade notes

- No database migration is required for this release.
- Install the catalog-import package when the deployment needs the BNTL, JMM,
  NLF, DNB, or UBW profiles.
- Enable background imports only on deployments with a persistent queue worker.

## [0.3.3] - 2026-09-19

### Fixed

- Read the configured Elasticsearch index from Laravel's cached configuration
  so production cache builds do not fall back to the default `refs` index.

## [0.3.2] - 2026-09-19

### Changed

- Removed the Laravel Collective compatibility dependency after replacing the
  remaining Form and HTML facade usage with native Blade and HTML.

## [0.3.1] - 2026-09-18

### Added

- Published configuration needed by the optional Embed and Tieck presentation
  packages.

## [0.3.0] - 2026-09-18

### Added

- Documented presentation extensions and named queue operation for multiple
  YARM installations.

### Changed

- Delegated embedded-access authentication and scope handling to the optional
  `yarm/embed` package.

## [0.2.1] - 2026-09-17

### Changed

- Removed the legacy hard-coded Tieck presentation fallback in favor of the
  presentation extension API.

## [0.2.0] - 2026-09-17

### Added

- Added presentation and citation-style extension registries with deterministic
  registration priorities.
- Added PHP 8.3 runtime support and normalized Composer package metadata.

## [0.1.0] - 2026-09-17

### Added

- Published the initial documented YARM core package.

[Unreleased]: https://github.com/HVanUffelen/yarm/compare/v0.8.72...master
[0.8.72]: https://github.com/HVanUffelen/yarm/compare/v0.8.71...v0.8.72
[0.8.71]: https://github.com/HVanUffelen/yarm/compare/v0.8.70...v0.8.71
[0.8.70]: https://github.com/HVanUffelen/yarm/compare/v0.8.69...v0.8.70
[0.8.69]: https://github.com/HVanUffelen/yarm/compare/v0.8.68...v0.8.69
[0.8.68]: https://github.com/HVanUffelen/yarm/compare/v0.8.67...v0.8.68
[0.8.67]: https://github.com/HVanUffelen/yarm/compare/v0.8.66...v0.8.67
[0.8.66]: https://github.com/HVanUffelen/yarm/compare/v0.8.65...v0.8.66
[0.8.65]: https://github.com/HVanUffelen/yarm/compare/v0.8.64...v0.8.65
[0.8.64]: https://github.com/HVanUffelen/yarm/compare/v0.8.63...v0.8.64
[0.8.63]: https://github.com/HVanUffelen/yarm/compare/v0.8.62...v0.8.63
[0.8.62]: https://github.com/HVanUffelen/yarm/compare/v0.8.61...v0.8.62
[0.8.61]: https://github.com/HVanUffelen/yarm/compare/v0.8.60...v0.8.61
[0.8.60]: https://github.com/HVanUffelen/yarm/compare/v0.8.59...v0.8.60
[0.8.59]: https://github.com/HVanUffelen/yarm/compare/v0.8.58...v0.8.59
[0.8.58]: https://github.com/HVanUffelen/yarm/compare/v0.8.57...v0.8.58
[0.8.57]: https://github.com/HVanUffelen/yarm/compare/v0.8.56...v0.8.57
[0.8.56]: https://github.com/HVanUffelen/yarm/compare/v0.8.55...v0.8.56
[0.8.55]: https://github.com/HVanUffelen/yarm/compare/v0.8.54...v0.8.55
[0.8.54]: https://github.com/HVanUffelen/yarm/compare/v0.8.53...v0.8.54
[0.8.53]: https://github.com/HVanUffelen/yarm/compare/v0.8.52...v0.8.53
[0.8.52]: https://github.com/HVanUffelen/yarm/compare/v0.8.51...v0.8.52
[0.8.51]: https://github.com/HVanUffelen/yarm/compare/v0.8.50...v0.8.51
[0.8.50]: https://github.com/HVanUffelen/yarm/compare/v0.8.49...v0.8.50
[0.8.49]: https://github.com/HVanUffelen/yarm/compare/v0.8.48...v0.8.49
[0.8.48]: https://github.com/HVanUffelen/yarm/compare/v0.8.47...v0.8.48
[0.8.47]: https://github.com/HVanUffelen/yarm/compare/v0.8.46...v0.8.47
[0.8.46]: https://github.com/HVanUffelen/yarm/compare/v0.8.45...v0.8.46
[0.8.45]: https://github.com/HVanUffelen/yarm/compare/v0.8.44...v0.8.45
[0.8.44]: https://github.com/HVanUffelen/yarm/compare/v0.8.43...v0.8.44
[0.8.43]: https://github.com/HVanUffelen/yarm/compare/v0.8.42...v0.8.43
[0.8.42]: https://github.com/HVanUffelen/yarm/compare/v0.8.41...v0.8.42
[0.8.41]: https://github.com/HVanUffelen/yarm/compare/v0.8.40...v0.8.41
[0.8.40]: https://github.com/HVanUffelen/yarm/compare/v0.8.39...v0.8.40
[0.8.39]: https://github.com/HVanUffelen/yarm/compare/v0.8.38...v0.8.39
[0.8.38]: https://github.com/HVanUffelen/yarm/compare/v0.8.37...v0.8.38
[0.8.37]: https://github.com/HVanUffelen/yarm/compare/v0.8.36...v0.8.37
[0.8.36]: https://github.com/HVanUffelen/yarm/compare/v0.8.35...v0.8.36
[0.8.35]: https://github.com/HVanUffelen/yarm/compare/v0.8.34...v0.8.35
[0.8.34]: https://github.com/HVanUffelen/yarm/compare/v0.8.33...v0.8.34
[0.8.33]: https://github.com/HVanUffelen/yarm/compare/v0.8.32...v0.8.33
[0.8.32]: https://github.com/HVanUffelen/yarm/compare/v0.8.31...v0.8.32
[0.8.31]: https://github.com/HVanUffelen/yarm/compare/v0.8.30...v0.8.31
[0.8.30]: https://github.com/HVanUffelen/yarm/compare/v0.8.29...v0.8.30
[0.8.29]: https://github.com/HVanUffelen/yarm/compare/v0.8.28...v0.8.29
[0.8.28]: https://github.com/HVanUffelen/yarm/compare/v0.8.27...v0.8.28
[0.8.27]: https://github.com/HVanUffelen/yarm/compare/v0.8.26...v0.8.27
[0.8.26]: https://github.com/HVanUffelen/yarm/compare/v0.8.25...v0.8.26
[0.8.25]: https://github.com/HVanUffelen/yarm/compare/v0.8.24...v0.8.25
[0.8.24]: https://github.com/HVanUffelen/yarm/compare/v0.8.23...v0.8.24
[0.8.23]: https://github.com/HVanUffelen/yarm/compare/v0.8.22...v0.8.23
[0.8.22]: https://github.com/HVanUffelen/yarm/compare/v0.8.21...v0.8.22
[0.8.21]: https://github.com/HVanUffelen/yarm/compare/v0.8.20...v0.8.21
[0.8.20]: https://github.com/HVanUffelen/yarm/compare/v0.8.19...v0.8.20
[0.8.19]: https://github.com/HVanUffelen/yarm/compare/v0.8.18...v0.8.19
[0.8.18]: https://github.com/HVanUffelen/yarm/compare/v0.8.17...v0.8.18
[0.8.17]: https://github.com/HVanUffelen/yarm/compare/v0.8.16...v0.8.17
[0.8.16]: https://github.com/HVanUffelen/yarm/compare/v0.8.15...v0.8.16
[0.8.15]: https://github.com/HVanUffelen/yarm/compare/v0.8.14...v0.8.15
[0.8.14]: https://github.com/HVanUffelen/yarm/compare/v0.8.13...v0.8.14
[0.8.13]: https://github.com/HVanUffelen/yarm/compare/v0.8.12...v0.8.13
[0.8.12]: https://github.com/HVanUffelen/yarm/compare/v0.8.11...v0.8.12
[0.8.11]: https://github.com/HVanUffelen/yarm/compare/v0.8.10...v0.8.11
[0.8.10]: https://github.com/HVanUffelen/yarm/compare/v0.8.9...v0.8.10
[0.8.9]: https://github.com/HVanUffelen/yarm/compare/v0.8.8...v0.8.9
[0.8.8]: https://github.com/HVanUffelen/yarm/compare/v0.8.7...v0.8.8
[0.8.7]: https://github.com/HVanUffelen/yarm/compare/v0.8.6...v0.8.7
[0.8.6]: https://github.com/HVanUffelen/yarm/compare/v0.8.5...v0.8.6
[0.8.5]: https://github.com/HVanUffelen/yarm/compare/v0.8.4...v0.8.5
[0.8.4]: https://github.com/HVanUffelen/yarm/compare/v0.8.3...v0.8.4
[0.8.3]: https://github.com/HVanUffelen/yarm/compare/v0.8.2...v0.8.3
[0.8.2]: https://github.com/HVanUffelen/yarm/compare/v0.8.1...v0.8.2
[0.8.1]: https://github.com/HVanUffelen/yarm/compare/v0.8.0...v0.8.1
[0.8.0]: https://github.com/HVanUffelen/yarm/compare/v0.7.1...v0.8.0
[0.7.1]: https://github.com/HVanUffelen/yarm/compare/v0.7.0...v0.7.1
[0.7.0]: https://github.com/HVanUffelen/yarm/compare/v0.6.4...v0.7.0
[0.6.4]: https://github.com/HVanUffelen/yarm/compare/v0.6.3...v0.6.4
[0.6.3]: https://github.com/HVanUffelen/yarm/compare/v0.6.2...v0.6.3
[0.6.2]: https://github.com/HVanUffelen/yarm/compare/v0.6.1...v0.6.2
[0.6.1]: https://github.com/HVanUffelen/yarm/compare/v0.6.0...v0.6.1
[0.6.0]: https://github.com/HVanUffelen/yarm/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/HVanUffelen/yarm/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/HVanUffelen/yarm/compare/v0.3.7...v0.4.0
[0.3.7]: https://github.com/HVanUffelen/yarm/compare/v0.3.6...v0.3.7
[0.3.6]: https://github.com/HVanUffelen/yarm/compare/v0.3.5...v0.3.6
[0.3.5]: https://github.com/HVanUffelen/yarm/compare/v0.3.4...v0.3.5
[0.3.4]: https://github.com/HVanUffelen/yarm/compare/v0.3.3...v0.3.4
[0.3.3]: https://github.com/HVanUffelen/yarm/compare/v0.3.2...v0.3.3
[0.3.2]: https://github.com/HVanUffelen/yarm/compare/v0.3.1...v0.3.2
[0.3.1]: https://github.com/HVanUffelen/yarm/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/HVanUffelen/yarm/compare/v0.2.1...v0.3.0
[0.2.1]: https://github.com/HVanUffelen/yarm/compare/v0.2.0...v0.2.1
[0.2.0]: https://github.com/HVanUffelen/yarm/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/HVanUffelen/yarm/releases/tag/v0.1.0
