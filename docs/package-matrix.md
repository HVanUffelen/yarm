# YARM package matrix

This page lists every known YARM package: what it does, where it lives, which
YARM Core versions it works with, and what is still needed before it can be
published.

It is the deliverable of work item #6. It builds on the audit in
[requirements](requirements.md) and [project status](project-status.md).
Each package has its own row in each table, so a package can be updated on
its own when it changes or becomes public.

*Last reviewed: 29 September 2026. Core at `master` commit `144eb28`; each
package at its `master` branch and latest tag on the same date.*

## How to read this page

- **Declared**: stated in the package's `composer.json`, README, or code, but
  not tested.
- **Verified**: confirmed by an installation or test recorded on this page or
  in a [release verification](RELEASE_VERIFICATION.md) record.
- **Not checked**: not yet inspected.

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
| `yarm/laravelcollective` | Renamed copy of the third-party LaravelCollective HTML and Form builders | [`dlbt/yarmLaravelcollectivevl12`](https://gitlab.phaidra.org/dlbt/yarmLaravelcollectivevl12) | No tags |
| `yarm/phaidra` | PHAIDRA repository integration: filters, view slots, statistics, and endpoints | [`dlbt/yarmPhaidra`](https://gitlab.phaidra.org/dlbt/yarmPhaidra) | [Tags](https://gitlab.phaidra.org/dlbt/yarmPhaidra/-/tags) |
| `yarm/servicetools` | Administrator tools for cleaning and converting data, such as missing geographic places, RIS conversion, and VIAF lookups | [`dlbt/yarmServicetools`](https://gitlab.phaidra.org/dlbt/yarmServicetools) | [Tags](https://gitlab.phaidra.org/dlbt/yarmServicetools/-/tags) |
| `yarm/tei` | TEI support, including the bundled Saxon-HE and TEI stylesheets | [`dlbt/yarmTei`](https://gitlab.phaidra.org/dlbt/yarmTei) | [Tags](https://gitlab.phaidra.org/dlbt/yarmTei/-/tags) |
| `yarm/visualizations` | Charts (ECharts) and the visualization menu | [`dlbt/yarmVisualizations`](https://gitlab.phaidra.org/dlbt/yarmVisualizations) | [Tags](https://gitlab.phaidra.org/dlbt/yarmVisualizations/-/tags) |
| `yarm/dlbt` | DLBT-specific DBNL delivery, statistics, branding, and deployment defaults | Not checked | Not checked |
| `yarm/embed` | Embedded access: authentication and scope, configuration, middleware, routes, and an Artisan command | Not checked | Not checked |
| `yarm/tieck` | Reference detail and citation-style registries; reference implementation of the presentation extension API | Not checked | Not checked |

The purposes of `yarm/dlbt`, `yarm/embed`, and `yarm/tieck` come from Core's
[changelog](../CHANGELOG.md) and [developer guide](DEVELOPER_GUIDE.md#reference-implementations);
their repositories have not been inspected.

## Compatibility

"Latest release" is the constraint in the package's newest tag. "Master" is
the constraint on its `master` branch, where it differs.

| Package | YARM Core, latest release | YARM Core, master | PHP | Other YARM packages |
| --- | --- | --- | --- | --- |
| `yarm/adminkeywords` | `^0.7.0 \|\| ^0.8.0` | Same | `^8.3` | None |
| `yarm/adminnames` | `^0.7.0 \|\| ^0.8.0` | `^0.8.8` (unreleased) | `^8.3` | None |
| `yarm/analyze` | `^0.7.0 \|\| ^0.8.0` | Same | `^8.3` | `yarm/bookshelf ^0.3.0` |
| `yarm/bookshelf` | `^0.7.0 \|\| ^0.8.0` | `^0.8.8` (unreleased) | `^8.3` | None |
| `yarm/catalog-import` | `^0.8.8` | Same | `^8.3` | None |
| `yarm/comments` | `^0.7.0 \|\| ^0.8.0` | Same | `^8.3` | None |
| `yarm/elasticsearch` | `^0.7.0 \|\| ^0.8.0` | Same | `^8.3` | None |
| `yarm/icontxt` | `^0.8.8` | Same | Not declared | `yarm/elasticsearch ^0.2.0` |
| `yarm/laravelcollective` | Doesn't require Core | Same | `^8.0` | None |
| `yarm/phaidra` | `^0.8.8` | Same | `^8.3` | None |
| `yarm/servicetools` | `^0.8.8` | Same | Not declared | None |
| `yarm/tei` | `^0.7.0 \|\| ^0.8.0` | Same | `^8.3` | None |
| `yarm/visualizations` | `^0.7.0 \|\| ^0.8.0` | Same | Not declared | None |
| `yarm/dlbt` | Not checked | Not checked | Not checked | Not checked |
| `yarm/embed` | Not checked | Not checked | Not checked | Not checked |
| `yarm/tieck` | Not checked | Not checked | Not checked | Not checked |

All constraints are declared, not tested. Core requires PHP 8.4, so PHP 8.4
applies to every package installed with Core, whatever the package declares.

### Database and services

| Package | Database | External services |
| --- | --- | --- |
| `yarm/analyze` | Core database only | A Voyant server (`YARM_VOYANT_URL`) |
| `yarm/elasticsearch` | Core database only | Elasticsearch, through the version 7 PHP client (`elasticsearch/elasticsearch ^7.11`) |
| `yarm/icontxt` | Core database, plus a separate PostgreSQL connection with pgvector | Elasticsearch (through `yarm/elasticsearch`), OpenAI or Azure OpenAI, ConvertAPI, and the `pdftotext` and OCRmyPDF command-line tools |
| `yarm/phaidra` | Core database only | The PHAIDRA API (`PHAIDRA_API`) |
| `yarm/servicetools` | Core database; one import tool uses PHP's `mysqli` functions directly, so it works with MySQL only | VIAF; Core's search index when one is installed |
| Other packages | Core database only | None found |

This is based on the package code and READMEs and has not been tested.
"Core database only" means the package opens no database connection of its
own. `yarm/bookshelf`, `yarm/comments`, and `yarm/icontxt` add their own
tables to the Core database through migrations.

## Installation

No package is published on Packagist, so `composer require yarm/<name>`
does not work for any of them yet. Until publication, a package can only be
installed from its Git repository, in the same way as Core (see
[Installing without Packagist](requirements.md#installing-without-packagist)).

| Package | Command after publication | Status |
| --- | --- | --- |
| `yarm/adminkeywords` | `composer require yarm/adminkeywords` | Unverified |
| `yarm/adminnames` | `composer require yarm/adminnames` | Unverified |
| `yarm/analyze` | `composer require yarm/analyze` | Unverified |
| `yarm/bookshelf` | `composer require yarm/bookshelf` | Unverified |
| `yarm/catalog-import` | `composer require yarm/catalog-import` | Unverified |
| `yarm/comments` | `composer require yarm/comments` | Unverified |
| `yarm/elasticsearch` | `composer require yarm/elasticsearch` | Unverified |
| `yarm/icontxt` | `composer require yarm/icontxt` | Unverified |
| `yarm/laravelcollective` | Not planned (see [Work still needed](#work-still-needed)) | Not applicable |
| `yarm/phaidra` | `composer require yarm/phaidra` | Unverified |
| `yarm/servicetools` | `composer require yarm/servicetools` | Unverified |
| `yarm/tei` | `composer require yarm/tei` | Unverified |
| `yarm/visualizations` | `composer require yarm/visualizations` | Unverified |
| `yarm/dlbt` | `composer require yarm/dlbt` | Unverified |
| `yarm/embed` | `composer require yarm/embed` | Unverified |
| `yarm/tieck` | `composer require yarm/tieck` | Unverified |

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

| Package | Uses the resolver | Requires `^0.8.8` |
| --- | --- | --- |
| `yarm/catalog-import` | Yes | Yes, released |
| `yarm/icontxt` | Yes | Yes, released |
| `yarm/phaidra` | Yes | Yes, released |
| `yarm/servicetools` | Yes | Yes, released |
| `yarm/adminnames` | Yes, on `master` | On `master` only; not yet released |
| `yarm/bookshelf` | Yes, on `master` | On `master` only; not yet released |
| `yarm/dlbt`, `yarm/tieck` | Yes, according to the [v0.8.8 release verification](RELEASE_VERIFICATION.md#2026-09-29-semantic-reference-data-rollout) | Not checked |
| Other packages | No | Not needed |

## Coordinated releases

When a package starts using a new Core API, release Core first:

1. Release the Core version that provides the API.
2. Release the package with its `yarm/yarm` constraint raised to that version.
3. Record both versions in a [release verification](RELEASE_VERIFICATION.md)
   entry.

The v0.8.8 semantic reference-data rollout followed this order for
catalog-import, icontxt, phaidra, servicetools, dlbt, and tieck.
`yarm/adminnames` and `yarm/bookshelf` have made the same change on `master`
and still need their release.

## Work still needed

| Package | Licensing | Cleanup | Testing | Publication |
| --- | --- | --- | --- | --- |
| `yarm/adminkeywords` | LICENSE present | Raise the Core constraint to a tested range | No tests | Not on Packagist |
| `yarm/adminnames` | LICENSE present | Release the `^0.8.8` change. Accepts `YARM_NAMESADMIN_RESTRICTED` as a fallback name for `YARM_ADMINNAMES_RESTRICTED`; check whether the fallback is still needed | No tests | Not on Packagist |
| `yarm/analyze` | **No LICENSE file**; `composer.json` says MIT | University of Vienna URLs in the test views `voyantTest.blade.php` and `test/test_frame.blade.php` | No tests | Not on Packagist |
| `yarm/bookshelf` | **No LICENSE file**; `composer.json` says MIT | Release the `^0.8.8` change | No tests | Not on Packagist |
| `yarm/catalog-import` | LICENSE present | None found | PHPUnit tests present | Not on Packagist |
| `yarm/comments` | **No LICENSE file**; `composer.json` says MIT | Raise the Core constraint to a tested range | No tests | Not on Packagist |
| `yarm/elasticsearch` | **No LICENSE file**; `composer.json` says MIT | Extra `composer_alt.lock` file in the repository | No tests | Not on Packagist |
| `yarm/icontxt` | LICENSE and third-party notices present | A specific Azure OpenAI endpoint is hard-coded in `src/Support/AI/ConfigurationFactory.php`; no PHP constraint declared | No tests | Not on Packagist |
| `yarm/laravelcollective` | Third-party MIT code (copyright Adam Engebretson); attribution must be kept | No YARM package requires it and it has no tags. Core stopped using it in 0.3.2. Decide whether it is still needed | No tests | Not planned |
| `yarm/phaidra` | LICENSE present | None found | One test file | Not on Packagist |
| `yarm/servicetools` | LICENSE present | The `mysqli`-based import tool (`refb2yarmCore.php`) is MySQL-only. Contains a DLBT-specific upload controller and an older copy of the RIS converter (`convertDataLFtoRISOld.php`). No PHP constraint declared | No tests | Not on Packagist |
| `yarm/tei` | LICENSE and third-party notices present | Raise the Core constraint to a tested range | No tests | Not on Packagist |
| `yarm/visualizations` | LICENSE and third-party notices present | No PHP constraint declared | No tests | Not on Packagist |
| `yarm/dlbt`, `yarm/embed`, `yarm/tieck` | Not checked | Not checked | Not checked | Not checked |

No package repository has a CI configuration, so no package tests run
automatically. Whether each repository is publicly visible has not been
checked; none of them is on Packagist.

## Sources and gaps

- **Core:** [`CHANGELOG.md`](../CHANGELOG.md),
  [developer guide](DEVELOPER_GUIDE.md#reference-implementations), and
  [release verification](RELEASE_VERIFICATION.md), at commit `144eb28`.
- **Packages:** the 13 repositories listed above, cloned on 29 September 2026:
  `composer.json` on `master` and in the newest tag, licence files, READMEs,
  source code, and tests.
- **Package list:** the Composer repository list of a maintained YARM
  deployment, plus the packages named in Core's changelog and documentation.

Not yet checked:

- the repositories of `yarm/dlbt`, `yarm/embed`, and `yarm/tieck`;
- whether any other YARM package exists that neither source mentions;
- whether each repository is publicly visible; and
- any installation or test of the packages.
