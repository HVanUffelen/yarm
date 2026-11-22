# YARM package matrix

This page lists every known YARM package: what it does, where it lives, which
YARM Core versions it works with, and what work is still open for it.

**Only YARM Core will be made public for now.** The optional packages stay
private, and whether any of them are published will be decided later (see
[decision 9](project-status.md#maintainer-decisions)).

It is the deliverable of work item #6. It builds on the audit in
[requirements](requirements.md) and [project status](project-status.md).
Each package has its own row in each table, so a package can be updated on
its own when it changes or becomes public.

*Last reviewed: 1 October 2026. Core at `master` commit `d4a495b`; each
package at its `master` branch and latest tag on the same date.
`yarm/servicetools` was checked again on 7 October 2026 at its newest tag.*

## How to read this page

- **Declared**: stated in the package's `composer.json`, README, or code, but
  not tested.
- **Verified**: confirmed by an installation or test recorded on this page or
  in a [release verification](RELEASE_VERIFICATION.md) record.

Package versions are not written into this page, because they change with
every release. Each package links to its tag list instead. Exact versions
belong in historical records such as the
[release verification](RELEASE_VERIFICATION.md).

## YARM Core

| Package | Repository | Versions | PHP | Laravel | Database |
| --- | --- | --- | --- | --- | --- |
| `yarm/yarm` | [`dlbt/yarmvl12`](https://gitlab.phaidra.org/dlbt/yarmvl12) | [Latest release](https://gitlab.phaidra.org/dlbt/yarmvl12/-/releases/permalink/latest) | 8.4 or newer | 12 | SQLite, MySQL 8.4 |

Core is not public yet. It will be published through a separate public
repository and on Packagist (see
[project status](project-status.md#maintainer-decisions)). The full Core
baseline is in [requirements](requirements.md).

## Optional packages

| Package | Purpose | Repository | Versions |
| --- | --- | --- | --- |
| `yarm/adminkeywords` | Administration tools for keywords | [`dlbt/yarmAdminkeywords`](https://gitlab.phaidra.org/dlbt/yarmAdminkeywords) | [Tags](https://gitlab.phaidra.org/dlbt/yarmAdminkeywords/-/tags) |
| `yarm/adminnames` | Administration tools for names, including name-enrichment Artisan commands | [`dlbt/yarmAdminnames`](https://gitlab.phaidra.org/dlbt/yarmAdminnames) | [Tags](https://gitlab.phaidra.org/dlbt/yarmAdminnames/-/tags) |
| `yarm/analyze` | Text analysis of references through a Voyant server | [`dlbt/yarmAnalyze`](https://gitlab.phaidra.org/dlbt/yarmAnalyze) | [Tags](https://gitlab.phaidra.org/dlbt/yarmAnalyze/-/tags) |
| `yarm/bookshelf` | The bookshelf feature: a user relation, filters, handlers, and view slots | [`dlbt/yarmbookshelf`](https://gitlab.phaidra.org/dlbt/yarmbookshelf) | [Tags](https://gitlab.phaidra.org/dlbt/yarmbookshelf/-/tags) |
| `yarm/catalog-import` | Catalog import profiles (BNTL, JMM, NLF, DNB, UBW) and the review workflow for Auto-checked imports. Formerly `yarm/catalog-import-profiles` | [`dlbt/yarmcatalogimport`](https://gitlab.phaidra.org/dlbt/yarmcatalogimport) | [Tags](https://gitlab.phaidra.org/dlbt/yarmcatalogimport/-/tags) |
| `yarm/comments` | Comments under reference detail views; switched on and off with `YARM_COMMENTS` | [`dlbt/yarmComments`](https://gitlab.phaidra.org/dlbt/yarmComments) | [Tags](https://gitlab.phaidra.org/dlbt/yarmComments/-/tags) |
| `yarm/elasticsearch` | Indexed search and language detection through Core's `SearchIndex` and `LanguageDetector` contracts | [`dlbt/yarmElasticsearch`](https://gitlab.phaidra.org/dlbt/yarmElasticsearch) | [Tags](https://gitlab.phaidra.org/dlbt/yarmElasticsearch/-/tags) |
| `yarm/icontxt` | iConTxt: reference metadata, PDF and OCR workflows, AI-assisted import and review, a chatbot, and its own importer | [`dlbt/YarmIcontxtvl12`](https://gitlab.phaidra.org/dlbt/YarmIcontxtvl12) | [Tags](https://gitlab.phaidra.org/dlbt/YarmIcontxtvl12/-/tags) |
| `yarm/laravelcollective` | **Archived.** Historical compatibility repository: a renamed copy of the third-party LaravelCollective HTML and Form builders. It is no longer part of the active package set | [`dlbt/yarmLaravelcollectivevl12`](https://gitlab.phaidra.org/dlbt/yarmLaravelcollectivevl12) | No tags, because no YARM package requires it any more |
| `yarm/phaidra` | PHAIDRA repository integration: filters, view slots, statistics, and endpoints | [`dlbt/yarmPhaidra`](https://gitlab.phaidra.org/dlbt/yarmPhaidra) | [Tags](https://gitlab.phaidra.org/dlbt/yarmPhaidra/-/tags) |
| `yarm/servicetools` | Administrator tools for cleaning and converting data, such as missing geographic places, RIS conversion, and VIAF lookups | [`dlbt/yarmServicetools`](https://gitlab.phaidra.org/dlbt/yarmServicetools) | [Tags](https://gitlab.phaidra.org/dlbt/yarmServicetools/-/tags) |
| `yarm/tei` | TEI support, including the bundled Saxon-HE and TEI stylesheets | [`dlbt/yarmTei`](https://gitlab.phaidra.org/dlbt/yarmTei) | [Tags](https://gitlab.phaidra.org/dlbt/yarmTei/-/tags) |
| `yarm/visualizations` | Charts (ECharts) and the visualization menu | [`dlbt/yarmVisualizations`](https://gitlab.phaidra.org/dlbt/yarmVisualizations) | [Tags](https://gitlab.phaidra.org/dlbt/yarmVisualizations/-/tags) |
| `yarm/dlbt` | Deployment profile for the Digital Library and Bibliography for Literature in Translation and Adaptation: DBNL author and bibliography endpoints, collection statistics, and branding | [`dlbt/yarmdlbt`](https://gitlab.phaidra.org/dlbt/yarmdlbt) | [Tags](https://gitlab.phaidra.org/dlbt/yarmdlbt/-/tags) |
| `yarm/embed` | Restricted YARM sessions for external websites and iframes, through signed requests or stable entry URLs | [`dlbt/yarmembed`](https://gitlab.phaidra.org/dlbt/yarmembed) | [Tags](https://gitlab.phaidra.org/dlbt/yarmembed/-/tags) |
| `yarm/tieck` | The Tieck reference detail presentation and `TIECK` citation style; reference implementation of the presentation extension API | [`dlbt/yarmtieck`](https://gitlab.phaidra.org/dlbt/yarmtieck) | [Tags](https://gitlab.phaidra.org/dlbt/yarmtieck/-/tags) |

## Compatibility

The constraints below come from each package's newest tag. On the review
date, every package's `master` branch declared the same constraints.

| Package | YARM Core | PHP | Other YARM packages |
| --- | --- | --- | --- |
| `yarm/adminkeywords` | `^0.7.0 \|\| ^0.8.0` | `^8.3` | None |
| `yarm/adminnames` | `^0.8.8` | `^8.3` | None |
| `yarm/analyze` | `^0.7.0 \|\| ^0.8.0` | `^8.3` | `yarm/bookshelf ^0.3.0` |
| `yarm/bookshelf` | `^0.8.8` | `^8.3` | None |
| `yarm/catalog-import` | `^0.8.8` | `^8.3` | None |
| `yarm/comments` | `^0.7.0 \|\| ^0.8.0` | `^8.3` | None |
| `yarm/elasticsearch` | `^0.7.0 \|\| ^0.8.0` | `^8.3` | None |
| `yarm/icontxt` | `^0.8.11` | Not declared | `yarm/elasticsearch ^0.2.0` |
| `yarm/laravelcollective` (archived) | Doesn't require Core | `^8.0` | None |
| `yarm/phaidra` | `^0.8.8` | `^8.3` | None |
| `yarm/servicetools` | `^0.8.13` | Not declared | None |
| `yarm/tei` | `^0.7.0 \|\| ^0.8.0` | `^8.3` | None |
| `yarm/visualizations` | `^0.7.0 \|\| ^0.8.0` | Not declared | None |
| `yarm/dlbt` | `^0.8.8` | `^8.3` | None |
| `yarm/embed` | `^0.7.0 \|\| ^0.8.0` | `^8.3` | None |
| `yarm/tieck` | `^0.8.8` | `^8.3` | None |

All constraints are declared, not tested. Core requires PHP 8.4, so PHP 8.4
applies to every package installed with Core, whatever the package declares.

### Database and services

| Package | Database | External services |
| --- | --- | --- |
| `yarm/adminnames` | Core database only | Wikidata, through Core's name-authority enrichment |
| `yarm/analyze` | Core database only | A Voyant server (`YARM_VOYANT_URL`) |
| `yarm/elasticsearch` | Core database only | Elasticsearch, through the version 7 PHP client (`elasticsearch/elasticsearch ^7.11`) |
| `yarm/icontxt` | Core database, plus a separate PostgreSQL connection with pgvector | Elasticsearch (through `yarm/elasticsearch`), OpenAI or Azure OpenAI, ConvertAPI, and the `pdftotext` and OCRmyPDF command-line tools |
| `yarm/phaidra` | Core database only | The PHAIDRA API (`PHAIDRA_API`) |
| `yarm/servicetools` | Core database; two legacy tools also open a separately configured MySQL connection (`SERVICETOOLS_LEGACY_DB_*` settings) through PHP's `mysqli` functions, so they work with MySQL only | VIAF; Core's search index when one is installed |
| Other packages | Core database only | None found |

This is based on the package code and READMEs and has not been tested.
"Core database only" means the package opens no database connection of its
own. `yarm/bookshelf`, `yarm/comments`, and `yarm/icontxt` add their own
tables to the Core database through migrations.

## Installation

The optional packages stay private and are not on Packagist. A package can
only be installed by someone with access to its Git repository: add the
repository to the Laravel application first, as described for Core in
[Installing without Packagist](requirements.md#installing-without-packagist),
then run the command below.

| Package | Command | Status |
| --- | --- | --- |
| `yarm/adminkeywords` | `composer require yarm/adminkeywords` | Unverified |
| `yarm/adminnames` | `composer require yarm/adminnames` | Unverified |
| `yarm/analyze` | `composer require yarm/analyze` | Unverified |
| `yarm/bookshelf` | `composer require yarm/bookshelf` | Unverified |
| `yarm/catalog-import` | `composer require yarm/catalog-import` | Unverified |
| `yarm/comments` | `composer require yarm/comments` | Unverified |
| `yarm/elasticsearch` | `composer require yarm/elasticsearch` | Unverified |
| `yarm/icontxt` | `composer require yarm/icontxt` | Unverified |
| `yarm/laravelcollective` | Not applicable: archived | Not applicable |
| `yarm/phaidra` | `composer require yarm/phaidra` | Unverified |
| `yarm/servicetools` | `composer require yarm/servicetools` | Unverified |
| `yarm/tei` | `composer require yarm/tei` | Unverified |
| `yarm/visualizations` | `composer require yarm/visualizations` | Unverified |
| `yarm/dlbt` | `composer require yarm/dlbt` | Unverified |
| `yarm/embed` | `composer require yarm/embed` | Unverified |
| `yarm/tieck` | `composer require yarm/tieck` | Unverified |

"Unverified" refers to the command above. For v0.8.8, the
[release verification](RELEASE_VERIFICATION.md#2026-09-29-semantic-reference-data-rollout)
records that the coordinated releases of catalog-import, icontxt, phaidra,
dlbt, servicetools, and tieck were installed in four maintained applications.
That confirms these packages in existing applications, but not the
installation steps above in a new application.

Most packages need further steps after `composer require`, such as
`php artisan vendor:publish` with the package's service provider and
`php artisan migrate`. These are described in each package's README and have
not been verified.

## Reference-data compatibility

Since Core 0.8.8, reference data (statuses, roles, languages, and similar
lists) is identified by stable names, language codes, and slugs. Numeric IDs
are local to each database. See [Reference data](REFERENCE_DATA.md).

For packages this means:

- A package that uses Core's reference-data resolver must require
  `yarm/yarm ^0.8.8` or newer.
- Package configuration must use semantic values, not numeric IDs.
- Runtime compatibility depends on whether the package resolves reference
  data by semantic key. The numeric IDs in a sample or seeded database say
  nothing about compatibility, because they differ between installations.

| Package | Uses the resolver | Minimum Core |
| --- | --- | --- |
| `yarm/adminnames` | Yes | `^0.8.8` |
| `yarm/bookshelf` | Yes | `^0.8.8` |
| `yarm/catalog-import` | Yes | `^0.8.8` |
| `yarm/icontxt` | Yes | `^0.8.11` |
| `yarm/phaidra` | Yes | `^0.8.8` |
| `yarm/servicetools` | Yes | `^0.8.13` |
| `yarm/dlbt` | Yes | `^0.8.8` |
| `yarm/tieck` | Yes | `^0.8.8` |
| Other packages | No | No resolver requirement |

**Language codes.** Since Core 0.8.11, the seeder creates one language row
per ISO code, including Dutch (`dut`) and Papiamento (`pap`). The former
regional names, such as "Dutch (Suriname)" and "Papiamentu (Curaçao/Bonaire)",
remain accepted as aliases for those rows. Core 0.8.9 had briefly added
separate regional rows that shared these codes; 0.8.10 fixed how the resolver
handled them, and 0.8.11 replaced them with one row per code.

## Coordinated releases

When a package starts using a new Core API, release Core first:

1. Release the Core version that provides the API.
2. Release the package with its `yarm/yarm` constraint raised to that version.
3. Record both versions in a [release verification](RELEASE_VERIFICATION.md)
   entry.

For a package that is public, or about to be, each release also follows
[Publishing an optional package](packages/release-workflow.md).

The v0.8.8 semantic reference-data rollout followed this order for
catalog-import, icontxt, phaidra, servicetools, dlbt, and tieck.
`yarm/adminnames` and `yarm/bookshelf` followed on 30 September 2026 with
releases that require `yarm/yarm ^0.8.8`. The 0.8.11 language consolidation
followed the same order: `yarm/icontxt` and `yarm/servicetools` were released
with `yarm/yarm ^0.8.11`. After VIAF changed its API, Core 0.8.13 repaired
the VIAF lookups, and `yarm/servicetools` 0.4.4 followed with
`yarm/yarm ^0.8.13`.

## Work still needed

| Package | Licensing | Cleanup | Testing | Publication |
| --- | --- | --- | --- | --- |
| `yarm/adminkeywords` | LICENSE present | The Core constraint still allows 0.7; limit it to tested versions | No tests | Private for now |
| `yarm/adminnames` | LICENSE present | Accepts `YARM_NAMESADMIN_RESTRICTED` as a fallback name for `YARM_ADMINNAMES_RESTRICTED`; check whether the fallback is still needed | No tests | Private for now |
| `yarm/analyze` | **No LICENSE file**; `composer.json` says MIT | University of Vienna URLs in the test views `voyantTest.blade.php` and `test/test_frame.blade.php`. The Core constraint still allows 0.7; limit it to tested versions | No tests | Private for now |
| `yarm/bookshelf` | **No LICENSE file**; `composer.json` says MIT | None found | No tests | Private for now |
| `yarm/catalog-import` | LICENSE present | Its bulk-review workflow is documented in the package's own `BULK_REVIEW.md`. Core's documentation no longer links to it; public documentation will be written once the package is published | PHPUnit tests present | Private for now |
| `yarm/comments` | **No LICENSE file**; `composer.json` says MIT | The Core constraint still allows 0.7; limit it to tested versions | No tests | Private for now |
| `yarm/elasticsearch` | **No LICENSE file**; `composer.json` says MIT | Extra `composer_alt.lock` file in the repository. The Core constraint still allows 0.7; limit it to tested versions | No tests | Private for now |
| `yarm/icontxt` | LICENSE and third-party notices present | no PHP constraint declared | No tests | Private for now |
| `yarm/laravelcollective` | Third-party MIT code (copyright Adam Engebretson); attribution must be kept | Archived and removed from the active package set. No YARM package requires it; Core stopped using it in 0.3.2 | No tests | Private; archived |
| `yarm/phaidra` | LICENSE present | None found | One test file | Private for now |
| `yarm/servicetools` | LICENSE present | These two legacy tools still use a separately configured MySQL connection, so they are MySQL-only. Also contains an older copy of the RIS converter (`convertDataLFtoRISOld.php`). No PHP constraint declared | No tests | Private for now |
| `yarm/tei` | LICENSE and third-party notices present | The Core constraint still allows 0.7; limit it to tested versions | No tests | Private for now |
| `yarm/visualizations` | LICENSE and third-party notices present | No PHP constraint declared. The Core constraint still allows 0.7; limit it to tested versions | No tests | Private for now |
| `yarm/dlbt` | LICENSE present | Specific to one deployment (DLBT branding, website and DBNL endpoints) | One test file | Private for now |
| `yarm/embed` | LICENSE present | The Core constraint still allows 0.7; limit it to tested versions | Two test files | Private for now |
| `yarm/tieck` | LICENSE present | The README still says it requires YARM Core `^0.3.0`; `composer.json` requires `^0.8.8` | Three test files | Private for now |

No package repository has a CI configuration, so no package tests run
automatically. All 16 package repositories are private on GitLab (checked on
30 September 2026), and none of them is on Packagist. They stay private for
now; only Core will be published.

A package is marked public on this page only after it has gone through
[Publishing an optional package](packages/release-workflow.md), including a
verification record of its installation from Packagist.

## Sources and gaps

- **Core:** [`CHANGELOG.md`](../CHANGELOG.md),
  [developer guide](DEVELOPER_GUIDE.md#reference-implementations), and
  [release verification](RELEASE_VERIFICATION.md), at commit `d4a495b`.
- **Packages:** the 16 repositories listed above, as of 1 October 2026:
  `composer.json` on `master` and in the newest tag, licence files, READMEs,
  source code, and tests.
- **Package list:** the Composer repository list of a maintained YARM
  deployment, plus `yarm/dlbt`, `yarm/embed`, and `yarm/tieck`, which Core's
  changelog and documentation name and whose repositories are in the same
  GitLab group.

Not yet checked:

- whether any other YARM package exists that none of these sources mention;
  and
- any installation or test of the packages.
