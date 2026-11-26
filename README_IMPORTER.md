# YARM Importer

This document describes the normal YARM bibliography importer. iConTxt has its own importer documentation in `vendor/yarm/icontxt/README_IMPORTER.md`.

## Workflow

Use:

- route/view: `GET /import`
- submit endpoint: `POST /import-data`
- controller: `Yarm\Yarm\Http\Controllers\ImportController`
- permission: `import-ref`

The importer accepts pasted records or an uploaded file. Do not provide both at the same time.

Supported source formats are detected from the input:

- RIS
- ISI
- Endnote tagged text
- BibTeX
- MARC21 XML
- MODS XML

The optional `Source of Data` field is passed into the importer persistence layer. It is used for source-specific behavior such as DNB, NLF, UBW, and Jack Mc Martin import handling.

## Background Imports

The import form starts imports in the background by default when the Laravel installation is explicitly enabled and prepared for queues. The checkbox can be unchecked to run the old synchronous request/response workflow.

The checkbox is only shown when `ImportRunService::backgroundImportsAvailable()` returns true. This requires:

- `YARM_BACKGROUND_IMPORTS=true`
- `QUEUE_CONNECTION` is not `sync`
- the `yarm_import_runs` table exists
- when `QUEUE_CONNECTION=database`, the `jobs` table exists

If the checkbox is hidden, the importer uses the synchronous request/response workflow. If a request manually submits `run_in_background=1` while queues are unavailable, the controller also falls back to synchronous import.

The recent background-imports panel follows the same availability check. It is
hidden when background imports are not explicitly enabled, while existing run
status URLs remain available for direct access.

Background runs are stored in `yarm_import_runs` with type `yarm`. The shared status page is:

```text
/import-runs/{id}
```

Skipped records can be downloaded from:

```text
/import-runs/{id}/skipped
```

The status page shows:

- processed records
- imported records
- updated records
- skipped duplicate records
- failed records
- source format
- last imported dataset link

Queue setup is documented in `README_QUEUE_WORKER.md`.

## Service Boundaries

The importer is split into these main services:

- `ImportWorkflowService`: validates input, detects source format, converts input, builds result messages, and can return structured import results for background jobs.
- `ImportConversionService`: converts RIS, ISI, Endnote, BibTeX, MARC, and MODS input into the internal import data array.
- `ImportPersistenceService`: writes converted records to the database and tracks skipped duplicate indexes.
- `ImportRefPreparationService`: maps converted import data onto a YARM `Ref`.
- `ImportRunService`: owns shared import-run creation, recent-run lookup, authorization, and skipped-record downloads.
- `ImportDuplicateCheckService`: shared duplicate detection for normal YARM imports and package importers.
- `ImportTranslationGroupService`: shared post-store group linking for normal YARM imports and package importers.
- `ImportLanguageRepairService`: optional post-store language repair for configured import profiles.
- `NameAuthorityEnrichmentService`: shared VIAF/Wikidata/GND/ISNI/ORCID enrichment for imported names and AdminNames.
- `ImportNoteService`: appends and removes temporary importer action notes.

The queued job for normal imports is:

- `Yarm\Yarm\Jobs\ProcessYarmImportRunJob`

## Source Profiles

Source-specific import behavior belongs in `yarm-import.php`, not in `.env`.

Configuration lives in:

- package default: `vendor/yarm/yarm/src/config/yarm-import.php`
- published app override: `config/yarm-import.php`

Profiles can configure duplicate identifiers, MARC cleanup, genre mapping, relator handling, translation filtering, language repair, controlled language creation, iConTxt AI fallback, authority enrichment, direct group linking, translation groups, and import-note behavior. The `Source of Data` form value selects the matching profile. If no source is entered, the importer uses the standard import flow and leaves the source library empty.

Common profile keys include:

- `source_library`: label written to `refs.source_library`, optionally enriched with stable source record IDs.
- `group`: existing YARM group name to attach every stored ref from this profile to, for example `BNTL` or `UBW`.
- `name_authority_enrichment`: post-import name enrichment through `NameAuthorityEnrichmentService`.
- `translation_groups`: optional target-language-specific group mappings.
- `keyword_derivation_rules`: rules that add keyword codes when an imported keyword is one of the given prefixes followed by a listed value.

Project-specific keyword codes come from extension packages such as `yarm/catalog-import` (from v0.8.68), through the `import.keyword-derivation` filter described in the [developer guide](docs/DEVELOPER_GUIDE.md#filters).

The `group` key only links to an existing row in `groups`; it does not create groups. Add missing groups on each server before importing.

Example group insert:

```sql
INSERT INTO `groups` (`name`, `enabled`, `created_at`, `updated_at`)
SELECT 'BNTL', 'true', NOW(), NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `groups` WHERE `name` = 'BNTL'
);
```

## Duplicate Checking

Normal imports use `ImportDuplicateCheckService`. Duplicate checking compares:

- the YARM hash built from author plus `title`, `container`, `year`, and `edition`;
- configured source-library identifiers such as NLF IDs and Austrian union catalogue IDs;
- an optional alternate first-edition hash when `yarm-import.duplicate_check.empty_edition_matches_first_edition` is enabled.

Source profiles can preserve MARC record identifiers for duplicate checks. The BNTL profile appends MARC `controlfield 001` to the configured source library as `BNTL (001)`. If `controlfield 003` exists, the stored value is `BNTL (003-001)`. The duplicate checker extracts that bracketed value through `yarm-import.duplicate_check.source_library_id_patterns`. BNTL marks that pattern with `stop_on_match`, so a stable source-ID match is accepted immediately and weaker hash/title duplicate checks are skipped.

Configuration lives in:

- package default: `vendor/yarm/yarm/src/config/yarm-import.php`
- published app override: `config/yarm-import.php`
- config key: `duplicate_check`

Skipped duplicate records are kept in their original source format where possible. MARC and MODS skipped records are wrapped back into valid XML collection roots for download.

## MARC Translation Filter

Source profiles can require explicit translation evidence before a converted MARC record is stored. This is configured per profile at:

- package default: `vendor/yarm/yarm/src/config/yarm-import.php`
- published app override: `config/yarm-import.php`
- config key: `profiles.*.translation_filter`

At the moment the UBW profile enables this filter. A MARC record is accepted as a translation when at least one enabled criterion is true:

- `041` first indicator is `1`.
- `041$h` is present.
- a contributor relator code `trl` is present.
- more than one `041$a` language code is present.
- a `500` or `546` MARC note matches a translation phrase. During MARC conversion the importer concatenates that field's subfields and checks for phrases such as `translation of`, `translated from`, `transl. from`, `übers.`, `übersetzt`, `übertr.`, `traduit de`, `vertaald uit`, or `vertaling uit`.
- a `246` title-variant field explicitly marks an original title, for example `original title`, `Titel der Vorlage`, or `Einheitssachtitel`.
- an added-entry title field `700`, `710`, `711`, or `730` contains both `$t` and `$l`.
- a MARC `130/240$l` language marker is present and the converted original/uniform title differs from the converted imported title, for example `240$a Genesis $l dt.` with `245$a Die Genesis`.
- if enabled for a profile, any converted import field matches one of the configured textual translation evidence patterns. This deterministic broad fallback is disabled for UBW by default because the phrase list is incomplete.
- if an extension registers a translation-candidate handler and `translation_candidate.enabled` is true, uncertain records are sent to that handler. It may accept the record and return source and target languages, which are copied into `languageOriginal` and `languageTarget` before normal persistence.

MARC `130/240$l` language markers are not translation evidence by themselves when the converted original/uniform title and imported title are missing or the same. They may still be used later to fill the target language and remove the marker from the imported original title.

If `translation_filter.enabled` is false, or `require_marc_translation_evidence` is false, the importer does not apply this MARC translation gate.

The post-import iConTxt language repair remains separate. The pre-import schema checks `isTranslation` plus optional languages; the post-import schema only repairs missing languages for records that were already stored.

For source-language repair, the iConTxt prompts allow a narrow classical-author fallback. When explicit translation evidence already exists but source-language metadata is missing, the model may use established original-language knowledge for well-known ancient authors, for example Herodotus or Thucydides as `Greek (ancient)` and Cicero or Virgil as `Latin`. This exception does not allow broad modern author nationality inference.

## Language Repair

Profiles can run language repair immediately after a ref is stored. This is controlled by `profiles.*.language_repair` and the optional extension-owned `profiles.*.metadata_repair` hook.

The deterministic YARM repair can:

- detect a target language marker after the original/uniform title, for example German cataloguing abbreviations such as `dt.`, `engl.`, or `franz.`;
- set `language_target_id` when the resolved language exists in the YARM language table;
- optionally create a missing language first when `profiles.*.auto_create_missing_languages.enabled` is true and the value resolves through the controlled `Yarm\Yarm\Support\Locale` registry with an ISO-639-2 code;
- remove the marker from the original title only after the language was stored successfully;
- inspect configured source-language hint phrases in notes, for example `aus dem {form}`, `translated from {form}`, `traduit du {form}`, or `vertaald uit het {form}`;
- use Elasticsearch title language detection when Elasticsearch is enabled and the configured method requires it.

If the marker cannot be resolved to an existing or safely created YARM language, the marker is kept in the original title so the information is not lost and can be repaired later.

Controlled missing-language creation is intentionally conservative:

- it is configured per source profile;
- the UBW profile enables it first;
- it only uses `Locale::resolveLanguage()` entries from the controlled registry;
- it never creates languages from raw AI/ES free text alone;
- new rows are created with `enabled=false` by default, because `enabled` controls UI language selection, not whether a stored language can be used by imported refs.

Before enabling or after extending the controlled registry, compare it with the database:

```bash
php artisan yarm:languages:sync-locale
php artisan yarm:languages:sync-locale --apply --enabled=false
```

The command is a dry-run unless `--apply` is passed. It matches existing languages by name, ISO-639-2 code, or ISO-639-1 code and creates only controlled registry entries with an ISO-639-2 code.

To audit the remaining legacy language-form dictionaries against the controlled registry, use:

```bash
php artisan yarm:languages:audit-legacy-locale
php artisan yarm:languages:audit-legacy-locale --show-resolved
```

The audit reports unresolved forms that still need a controlled entry or an alias, and mismatches where a legacy label resolves to a different controlled name. This is the safe checklist before shrinking `SOURCE_LANGUAGE_FORMS` or `GERMAN_CATALOGUING_LANGUAGE_MARKERS`.

When iConTxt is installed, the importer can also call `Yarm\Icontxt\Services\IConTxt\IConTxtImportMetadataRepairService`. It uses the iConTxt LLM configuration:

- provider: `config('icontxt.iConTxtLLM')`
- model: `config('icontxt.iConTxtCheckDataModel')`
- temperature: `config('icontxt.iConTxt_InfoEtc_Temperature')`

The pre-import AI candidate check uses the `ImportedReferenceTranslationCandidate` schema. The post-import metadata repair uses the `ImportedReferenceMetadataRepair` schema. Both send structured import/ref fields, not a final citation string.

If both source and target language are complete after repair, the profile can promote the ref status to the configured status, normally `Auto-checked`.

AI import repair writes debug/info/warning messages to:

```text
storage/logs/iConTxt.log
```

AI usage is recorded through the normal iConTxt AI response flow.

## Name Authority Enrichment

Profiles can enable post-import authority enrichment for imported names:

```php
'name_authority_enrichment' => [
    'enabled' => true,
    'fallback_search_by_name' => true,
],
```

When an imported name already has a `VIAF_id`, the service reads the VIAF cluster directly. When `GND_id` or `ISNI_id` is present, it first tries VIAF source-ID lookup and, if needed, a name search that is accepted only when the candidate contains the same imported identifier.

From v0.8.61, if GND lookups are switched on and the person has a `GND_id`, the service reads the GND record first. If it saves the GND data, if the data was already there, or if the GND lookup is postponed, it sends no VIAF request for that person. Otherwise it continues with VIAF, if VIAF lookups are on. See [GND lookups](docs/INSTALLATION.md#gnd-lookups-optional).

If `fallback_search_by_name` is true and no authority identifier is available, the service may search VIAF/Wikidata by name and accept only unambiguous matches. This is useful for sources such as BNTL or DNB where records may not contain person authority IDs. Profiles with imported identifiers but higher ambiguity risk, such as UBW, can leave broad name fallback disabled while still allowing identifier-verified enrichment.

## Importer Action Notes

When the importer or iConTxt repair takes important metadata actions during import, it can append a temporary note block to `refs.notes`. The block is rendered in the detail view as a red Bootstrap alert so editors can see which automatic decisions and changes were made.

The stored marker block uses:

```text
[YARM_IMPORTER_NOTE_START]
Importer preparation actions during import
- Target language set to German from MARC 041$a.
[YARM_IMPORTER_NOTE_END]
```

Other headings identify later steps, for example `Post-import language repair actions during import` or the generic `Importer actions during import`.

The marker is plain text in the database. Rendering happens in `Ref::convertMarkdownToHTML()`.

After editors have checked the records, importer notes can be removed with:

```bash
php artisan yarm:cleanup-importer-notes --dry-run
php artisan yarm:cleanup-importer-notes
```

By default, the cleanup command removes notes only from refs with status IDs `1,5` (`Checked`, `Auto-checked`). It removes both the marked importer-note blocks and legacy iConTxt importer quality-check notes that start with `Auto-check failed:`. Options:

- `--status=1,5`: comma-separated status IDs
- `--limit=100`: maximum number of refs to clean
- `--dry-run`: report matches without changing data

## Import Translation Groups

Imports can link stored refs to existing YARM groups after persistence. Generic source mappings live in:

- package default: `vendor/yarm/yarm/src/config/yarm-import.php`
- published app override: `config/yarm-import.php`
- config key: `translation_groups.sources`

Example:

```php
'translation_groups' => [
    'sources' => [
        'Source label' => [
            '*' => 'GroupX',
            'German' => 'DLde',
            'Italian' => 'DLit',
        ],
    ],
],
```

The source key is matched against the import's `Source of Data` label. Language keys are YARM target language names resolved from `refs.language_target_id`. The wildcard entry `'*'` links every imported ref for that source, including records without a target language. Language-specific entries are added in addition to the wildcard.

Package importers can also provide their own profile-level mappings. The iConTxt bibliographic importer reads `icontxtImporter.profiles.*.translation_groups`, so source-specific language/group rules can stay with the source profile.

Only existing groups are linked, and existing ref/group links are not duplicated.

## Migrations

Background import runs require:

```text
vendor/yarm/yarm/src/database/migrations/2026_05_27_000003_create_yarm_import_runs_table.php
```

Database queues require Laravel's jobs table migration, which is included in the YARM package:

```text
vendor/yarm/yarm/src/database/migrations/0001_01_01_000002_create_jobs_table.php
```
