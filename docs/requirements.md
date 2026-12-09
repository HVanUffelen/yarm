# YARM Core requirements

This page lists what YARM Core needs in order to run. Every item links back to the
file it comes from, so you can check it yourself.

It is the technical baseline for the installation guides, prepared for work
item #5. If you change a
requirement in the code, update this page in the same merge request.

*Last reviewed: 1 October 2026, against `master` at commit `4deb09f`.*

## How to read this page

Each requirement says where its status comes from:

- **Verified in this audit**: confirmed by the clean-install test performed
  during this audit (see [Clean-install test record](#clean-install-test-record)).
- **Verified during earlier v0.8.0 release testing**: confirmed by the
  maintainers' clean installations for the v0.8.0 release. Not repeated in
  this audit.
- **Maintainer decision recorded**: decided by the maintainers, with a
  follow-up step still pending.
- **Confirmed by source inspection**: checked in the source code, not by a
  test.
- **Declared**: stated in package metadata or documentation, but not yet
  tested.

The [Ubuntu](installation/ubuntu.md), [Windows](installation/windows.md), and
[Docker](installation/docker.md) installation guides record their own tests.

## At a glance

| What | Requirement | Status |
| --- | --- | --- |
| PHP | 8.4 or newer | Declared in `composer.json`; verified in clean installations with SQLite and, in the Ubuntu guide test, with MySQL 8.4 |
| Laravel | 12.71 or newer | Required by `composer.json`; the earlier clean-install tests used 12.69 |
| Composer | Version 2; exact minimum not established | Verified in this audit (2.7.1) |
| Database | SQLite | Verified in this audit |
| Database | MySQL 8.4 | Verified during earlier v0.8.0 release testing, the v0.8.8 migration/seeding check, and the Ubuntu guide test |
| Reference data | Required semantic rows; installation-specific numeric IDs | Confirmed by source inspection and noncanonical-ID regression tests; checked in four maintained installations by the v0.8.8 fleet audit |
| Web server | A Laravel-supported web server | Nginx with PHP-FPM verified in the Ubuntu guide test; `php artisan serve` verified in this audit; Apache unverified |
| Node.js | Not required for a normal installation | Verified in this audit |
| Node.js | Node.js 24 LTS for rebuilding frontend assets | Maintainer decision recorded; clean build verification pending |
| Queue worker | Required only for background imports | Declared; not tested in this audit |
| Scheduler (cron) | Required only for VIAF lookups (from v0.8.33) and GND lookups (from v0.8.61) | With VIAF lookups tested on Ubuntu, Docker, and WSL2 with v0.8.34; with GND lookups tested on Ubuntu in a container, with MySQL 8.4 |

## PHP

YARM supports **PHP 8.4 or newer**. This is the minimum version stated in the
README and installation guide and confirmed by the maintainers. The current
Ubuntu server also runs PHP 8.4.

`composer.json` enforces this minimum with `"php": "^8.4"` (changed from
`^8.3` in release 0.8.6), so Composer refuses to install YARM on older PHP
versions.

The clean-install test performed during this audit used an earlier commit that
still allowed PHP 8.3, and succeeded on PHP 8.3.6 through administrator login.
It cannot be repeated on PHP 8.3 with current versions and does not verify
PHP 8.4. The current Docker test evidence below verifies the Core test suite on
PHP 8.4, but it is not a clean-install test. The second clean-install test
below installed release `v0.8.11` into a new Laravel application on PHP 8.4
with SQLite.

Sources: [`README.md`](../README.md),
[`docs/INSTALLATION.md`](INSTALLATION.md), and
[`composer.json`](../composer.json).

### PHP extensions

YARM itself requires these extensions:

| Extension | Why YARM needs it |
| --- | --- |
| `curl` | Fetching remote files and checking links |
| `dom` | Reading and writing XML (MODS, MARC) |
| `intl` | Language and locale handling |
| `libxml` | XML parsing |
| `simplexml` | XML parsing |
| `xsl` | MARC-to-MODS conversion stylesheets |
| `zip` | Word and spreadsheet exports |
| `gd` | Required by `phpoffice/phpspreadsheet`, which YARM Core uses for spreadsheet import and export |

`gd` is not listed in YARM's own `composer.json`; it comes from the
spreadsheet library. The second clean-install test showed that Composer refuses
to install YARM until `gd` is installed. What happens when another of these
extensions is missing hasn't been tested.

Laravel 12 also needs its usual extensions (for example `mbstring`, `openssl`,
`pdo`, `tokenizer`, `ctype`, `fileinfo`), plus the PDO driver for
your database: `pdo_sqlite` or `pdo_mysql`.

Sources: `require` section of [`composer.json`](../composer.json), and the
`require` section of `phpoffice/phpspreadsheet`.

## Framework and libraries

These are installed automatically by Composer. You don't need to install them
yourself.

| Package | Version | Used for |
| --- | --- | --- |
| `laravel/framework` | ^12.71 | The application framework |
| `laravel/sanctum` | ^4.2 | API tokens for the HTTP API |
| `guzzlehttp/guzzle` | ^7.10 | Looking up name authorities (such as VIAF) and validating links |
| `phpoffice/phpspreadsheet` | ^5.1 | Spreadsheet import and export |
| `phpoffice/phpword` | ^1.4 | Word export |
| `elibyy/tcpdf-laravel` | ^11.5 | PDF export |
| `tecnickcom/tcpdf` | ^6.10 | PDF generation, used by the PDF export |
| `smalot/pdfparser` | ^2.12 | Reading text from uploaded PDFs |

Source: [`composer.json`](../composer.json).

## Database

YARM Core officially supports SQLite and MySQL 8.4 as its primary application
database. Other MySQL versions, MariaDB, PostgreSQL, and SQL Server have not
been verified as primary databases for YARM Core.

- **SQLite**: the simplest option. Good for trying YARM out, personal use, and
  small installations.
- **MySQL 8.4**: recommended for larger, multi-user production installations.

Both were covered by clean Laravel 12 installations in the v0.8.0 release
testing. SQLite was also used in this audit's clean-install test.

Optional packages can have separate database requirements. In particular,
`yarm/icontxt` uses PostgreSQL for its own functionality; this does not by
itself establish PostgreSQL as a supported primary database for YARM Core.

Sources: [`docs/INSTALLATION.md`](INSTALLATION.md);
[`CHANGELOG.md`](../CHANGELOG.md) (0.8.0: "Support fresh SQLite installations
of YARM core alongside MySQL 8.4");
[`tests/Feature/DatabaseCompatibilityTest.php`](../tests/Feature/DatabaseCompatibilityTest.php);
the maintainers' decision to support SQLite and MySQL 8.4 for the first
public release.

## Web server and file permissions

YARM runs as a normal Laravel application, so it should work with any web
server that Laravel supports. This audit used Laravel's built-in development
server (`php artisan serve`). Nginx with PHP-FPM was tested with the
[Ubuntu guide](installation/ubuntu.md). Apache remains unverified.

The web-server user must be able to write to:

- `storage/`
- `bootstrap/cache/`
- the upload disk configured for YARM

Don't make these folders world-writable.

Source: [`docs/INSTALLATION.md`](INSTALLATION.md#file-permissions).

## Installing without Packagist

YARM is published on Packagist as
[`yarm/yarm`](https://packagist.org/packages/yarm/yarm), and the installation
guides use `composer require yarm/yarm`. If Composer can't use Packagist,
install YARM straight from its GitHub repository. Add the repository to the
Laravel app first:

```bash
composer config repositories.yarm '{"type": "vcs", "url": "https://github.com/HVanUffelen/yarm.git", "no-api": true}'
composer require yarm/yarm
```

`"no-api": true` makes Composer read the repository with Git. Without it,
Composer uses the GitHub API, which allows only a few requests without a
GitHub login, and the installation can fail with "Could not authenticate
against github.com".

To use a local copy of the repository instead, run
`composer config repositories.yarm vcs <path>` with the path of the copy.
Composer then installs the
[latest release](https://github.com/HVanUffelen/yarm/releases/latest)
from the repository's tags. The clean-install test used
`composer require yarm/yarm:dev-master`, which installs the current `master`
instead of a release.

| Install method | Status |
| --- | --- |
| `composer require yarm/yarm` from Packagist | Verified on 7 December 2026 without a GitHub login: Ubuntu 24.04 with SQLite and with MySQL 8.4 installed `v0.8.68` |
| Composer VCS repository, GitHub URL with `"no-api": true` | Verified on 7 December 2026 without a GitHub login: Ubuntu 24.04 with SQLite installed `v0.8.68` |
| Composer VCS repository, GitHub URL without `"no-api": true` | Fails without a GitHub login: "Could not authenticate against github.com" |
| Composer VCS repository, from a local copy of the repository | Verified in this audit with `dev-master`; installing a tagged release this way not yet tested |

Source: the clean-install test, and the Packagist installation test of
7 December 2026.

## System tools

These programs need to be on the server or computer where you install YARM:

| Tool | Why it's needed | Status |
| --- | --- | --- |
| PHP command line (`php`) | Runs Composer and `php artisan` | Verified in this audit |
| Composer 2 | Installs YARM and its libraries | Verified in this audit (2.7.1) |
| `unzip`, or PHP's `zip` extension | Composer uses it to unpack downloaded packages | Verified in this audit (both were present) |
| `git` | Only needed when installing YARM straight from a Git repository instead of Packagist | Verified in this audit |
| `systemd`, or another process manager | Only needed to keep the queue worker running for background imports | Declared; not tested in this audit |

You don't need Node.js or npm unless you rebuild the frontend assets (see
below).

Source: the clean-install test, and the
[queue worker guide](../README_QUEUE_WORKER.md).

## Background services

**Queue worker.** Needed only if background imports are switched on
(`YARM_BACKGROUND_IMPORTS=true`). The worker must run continuously. The repository
includes an example systemd service in
[`src/stubs/yarm-queue.service.stub`](../src/stubs/yarm-queue.service.stub).
Setup is described in the [queue worker guide](../README_QUEUE_WORKER.md). On
native Windows, Windows Task Scheduler keeps the worker running; the script
[`src/stubs/yarm-windows-tasks.ps1.stub`](../src/stubs/yarm-windows-tasks.ps1.stub)
creates the task. See
[Background imports and the scheduler](installation/windows.md#background-imports-and-the-scheduler).

**Scheduler.** Needed only if VIAF or GND lookups are switched on. YARM then
retries deferred VIAF lookups every minute and deferred GND lookups every five
minutes through Laravel's scheduler, so cron, or
another way of running `php artisan schedule:run` every minute, must be
available. On native Windows, a Task Scheduler task does this. See
[VIAF lookups](INSTALLATION.md#viaf-lookups-optional) and
[GND lookups](INSTALLATION.md#gnd-lookups-optional). Optional packages may add their own scheduled tasks.

## Frontend assets and Node.js

YARM ships with its JavaScript and CSS already built. **A normal installation
doesn't need Node.js.** This is verified: the clean-install test ran on a
machine without Node.js. After installing or updating, publish the assets with
`php artisan yarm:assets`.

Node.js is only needed if you want to change and rebuild the frontend. The
build uses Laravel Mix 6 (see [`src/root/package.json`](../src/root/package.json)).
The repository doesn't state a Node.js version. The maintainers' development
environment reports Node.js 24.13.0 and npm 11.6.2. Node.js 24 LTS will be
documented as the supported development version once a clean asset build has
been verified.

## YARM Core Artisan commands

Optional packages may register additional commands. The following commands are
provided by YARM Core:

| Command | What it does | When you use it |
| --- | --- | --- |
| `yarm:install` | Publishes YARM's config, migrations, seeders, views, and assets into the Laravel app | Once, when installing |
| `yarm:create-admin` | Creates an administrator account (there are no default credentials) | Once, when installing |
| `yarm:assets` | Refreshes the built JavaScript and CSS for YARM and installed packages | After every update |
| `yarm:configure-viaf` | Switches VIAF lookups on or off. When switching on, it prepares the request budget and, on Linux, adds the cron entry for Laravel's scheduler | When installing, or to change the choice later |
| `yarm:prepare-viaf` | Prepares and checks access to the VIAF request budget, without changing it | When setting up or checking VIAF lookups |
| `yarm:retry-viaf` | Retries VIAF lookups that were deferred. Laravel's scheduler runs it every minute | Automatically, when VIAF lookups are on |
| `yarm:configure-gnd` | Switches GND lookups on or off, prepares the folder, and sets up the scheduler | When installing, or to change the choice later |
| `yarm:prepare-gnd` | Prepares and checks access to the GND folder, without changing the recorded requests | When setting up or checking GND lookups |
| `yarm:retry-gnd` | Retries GND lookups that were deferred. Laravel's scheduler runs it every five minutes | Automatically, when GND lookups are on |
| `yarm:pdf-readable:recheck` | Re-checks whether stored PDFs contain readable text | Maintenance |
| `yarm:cleanup-importer-notes` | Removes temporary importer notes from references that have been checked | Maintenance |
| `yarm:languages:sync-locale` | Reports or creates database languages from YARM's list of locales | Maintenance |
| `yarm:languages:audit-legacy-locale` | Reports old language entries that YARM's locale list doesn't cover | Maintenance |
| `yarm:review-title-languages` | Fills in missing title languages using Elasticsearch. **Needs the Elasticsearch package.** | Maintenance |

`yarm:install`, `yarm:create-admin`, and `yarm:assets` ran successfully in the
clean-install test. The maintenance commands were not run.

Besides publishing package files, `yarm:install` checks and, when it can do so
safely, updates these host-application files:

- `bootstrap/providers.php`: registers
  `App\Providers\YarmHostAppServiceProvider`
- `bootstrap/app.php`: removes a host `routes/api.php` registration that would
  conflict with YARM's package API routes
- `app/Http/Controllers/Controller.php`: makes the application controller
  extend Laravel's base controller
- `app/Models/User.php`: adds Laravel Sanctum's `HasApiTokens` trait and YARM's
  `Users4Yarm` trait

If an update cannot be applied safely, the installer reports the required
manual change. It also writes `yarm-queue.service.example` to the application's
root directory.

Source: [`src/Console/`](../src/Console/) and the clean-install test output.

## Database setup: migrations and seeders

- **32 migrations** create and update YARM's tables. You run them with
  `php artisan migrate`. The migrations folder holds 34 files. The other two
  are copies of Laravel's own `cache` and `jobs` migrations. A fresh Laravel
  app has already run those, so `migrate` skips them.
- **Reference data** (roles, types, languages, licences, and other built-in lists)
  is loaded by one seeder:

  ```bash
  php artisan db:seed --class='Database\Seeders\YarmDatabaseSeeder'
  ```

  It runs 12 seeders. In the clean-install test, the slowest, `PlacesSeeder`,
  took about 2 seconds on SQLite. This seeder doesn't create a user. Use
  `yarm:create-admin` for that.

- **The complete `YarmDatabaseSeeder` remains the supported fresh-install
  path.** Its 12 seeders are additive and idempotent: existing rows and IDs
  are preserved when their stable key already exists, and missing baseline
  values are inserted. The schema always requires the reference tables, but
  `genres` and `places` may start empty when their features are unused;
  `groups` may start empty only when groups are disabled and no integration
  uses them. Core defaults, permissions, and standard workflows require rows
  in the other tables. The detailed row requirements and consequences are in
  [Reference data](REFERENCE_DATA.md).

  YARM does not yet provide or test a minimal seeding profile. Installations
  should run the complete seeder, then disable values they do not use rather
  than omit individual seeders. Administrator creation, application defaults,
  permissions, and reference-entry workflows couple several of these tables.

### Reference-data identity

Reference-data numeric IDs are local database keys. They may differ between
installations and must not be used as portable identifiers. YARM resolves
reference data through stable semantic keys:

- names for statuses, contributor roles, identifier types, record types,
  genres, licences, formats, and styles;
- ISO language codes or full language names for languages. The seeder
  creates one row per code, including `dut` (Dutch) and `pap` (Papiamento).
  The former regional names, such as "Dutch (Suriname)" and "Papiamentu
  (Curaçao/Bonaire)", remain accepted as aliases for those rows; and
- slugs for user roles.

The complete seeder creates the required semantic rows for a fresh
installation. An existing installation may retain different numeric IDs as
long as those semantic rows are present. Upgrades must not renumber or remap
existing reference data. API clients must discover IDs from the target
installation rather than copying seed IDs from documentation or another
database.

The seeders use the same semantic identity rules. They do not renumber,
update, or delete a matched row and are not a legacy-data cleanup tool.

Before a coordinated deployment, run the read-only publication fleet audit
documented in [Reference data](REFERENCE_DATA.md#auditing-publication-installations).
It checks portable configuration and required semantic rows without changing
the databases.

Core caches these semantic lookups and invalidates the relevant cache after
supported model changes. After direct maintenance outside the application,
clear the application cache before serving requests. Direct database changes
are not part of the normal installation or upgrade workflow.

Sources: [`src/database/migrations/`](../src/database/migrations/),
[`src/database/seeders/`](../src/database/seeders/).

## Configuration

[`src/config/yarm.php`](../src/config/yarm.php) defines YARM's Laravel
configuration namespace. It maps the host application's `YARM_*` environment
variables to values accessed at runtime through `config('yarm.*')` and
supplies defaults when variables are not set. Some settings fall back to
Laravel's standard database, mail, and filesystem configuration. A first
installation therefore only needs Laravel's own basics: `APP_URL`, the
database settings, and mail.

During installation, `yarm:install` publishes the package configuration to
the host application as `config/yarm.php`. Existing published configuration
is preserved unless the installer is explicitly run with `--force`. Configure
YARM through the host application's `.env` and published configuration file
rather than editing files under `vendor/`.

YARM configuration must use semantic names, codes, or slugs, which Core
resolves at runtime. Numeric reference-data IDs are installation-specific and are not part
of the supported configuration contract. Audit and convert existing published
configuration before moving it between installations or deploying the next
coordinated Core and optional-package releases.

After changing environment or configuration values in a deployment that uses
Laravel's configuration cache, refresh it with:

```bash
php artisan config:clear
php artisan config:cache
```

What each setting means is explained in [Configuration](CONFIGURATION.md). An
example file is in [`src/stubs/yarm.env.example`](../src/stubs/yarm.env.example).
For reference, these are the environment variables YARM reads:

- **Site identity:** `YARM_SYS_NAME`, `YARM_SYS_TITLE`, `YARM_SYS_ORGANISATION`,
  `YARM_SYS_ADMINISTRATOR`
- **Mail:** `YARM_MAIL_MAILER`, `YARM_MAIL_FROM_ADDRESS`, `YARM_MAIL_FROM_NAME`
- **Storage:** `YARM_DB_CONNECTION`, `YARM_STORAGE_DISK`, `YARM_UPLOADS_DISK`,
  `YARM_UPLOADS_ROOT`, `YARM_UPLOAD_FILES`, `YARM_UPLOAD_FILETYPES`
- **Features:** `YARM_GROUPS`, `YARM_PARENTS_CHILDREN`, `YARM_VIAF_ENABLED`
  (older name `YARM_VIAF`), `YARM_LOGIN_OBLIGATORY`, `YARM_BACKGROUND_IMPORTS`
- **GND lookups:** `YARM_GND_FIRST_ENABLED`, `YARM_GND_LEDGER`,
  `YARM_GND_REQUESTS_PER_MINUTE`
- **VIAF budget:** `YARM_VIAF_BUDGET_PATH`, from
  [`src/config/yarm-viaf.php`](../src/config/yarm-viaf.php)
- **Defaults and display:** `YARM_STANDARD_GROUP`, `YARM_STANDARD_CITATION_FORMAT`,
  `YARM_STANDARD_SORTORDER`, `YARM_SHOW_MODAL_NAMES`, `YARM_FILTERRESULTS_BY`,
  `YARM_DEFAULT_LANGUAGE`, `YARM_DEFAULT_TARGET_LANGUAGE`,
  `YARM_DEFAULT_EXPORT_FORMAT`, `YARM_DEFAULT_VIEW_STYLE`, `YARM_DEFAULT_LICENSE`
- **Limits:** `YARM_MAXIMUM_EXPORT`, `YARM_MAXIMUM_IMPORT`, `YARM_MAXIMUM_FULLTEXT`,
  `YARM_MAXIMUM_ADD_REMOVE_GROUPS`

Source: [`src/config/yarm.php`](../src/config/yarm.php).

The VIAF settings and `YARM_BACKGROUND_IMPORTS` are documented in
[Configuration](CONFIGURATION.md) and the environment example.
Since Core v0.8.12, the settings of the optional comments and adminnames
packages (`YARM_COMMENTS` and `YARM_ADMINNAMES_RESTRICTED`) are defined and
documented by those packages, not by Core. The obsolete `YARM_CORE` and
`YARM_CORE_GROUPS` settings, which no Core code or package used, have been
removed (see the [changelog](../CHANGELOG.md)).

## Licences

- **YARM itself:** MIT. See [`LICENSE`](../LICENSE).
- **Bundled third-party files:** the browser JavaScript bundle (jQuery, Bootstrap,
  Select2 and others, all under permissive licences), the Nunito font (SIL Open
  Font License 1.1), and the Library of Congress MARC-to-MODS stylesheet. Details
  are in [`THIRD_PARTY_NOTICES.md`](../THIRD_PARTY_NOTICES.md) and
  [`licenses/`](../licenses/).
- **Composer dependencies:** installed separately. Each carries its own licence.

## Clean-install test record

This audit added one clean-install test, covering YARM commit `ca0bed4` on
WSL2 with PHP 8.3.6 and SQLite. It did not test the supported PHP 8.4
configuration or later YARM releases. A second clean-install test, on
PHP 8.4 with SQLite and release `v0.8.11`, is recorded below. Earlier v0.8.0 release testing
covered clean Laravel 12 installations on SQLite and MySQL 8.4; those results
aren't repeated here.

The current Docker/Sail development environment runs PHP 8.4.21 and Laravel
12.69.2. On 29 September 2026, the Core package test suite passed there with
44 tests and 230 assertions. This verifies the current Core test suite on PHP
8.4 in an existing application. That test-suite run does not verify installation
from scratch, Composer installation into a new host application, or a clean
database.

For the v0.8.8 release, a disposable MySQL 8.4 database in the existing
Docker/Sail application was rebuilt from the published Core migrations. The
complete `YarmDatabaseSeeder` then ran twice, and all twelve reference-table
row counts remained unchanged on the second run. This verified the v0.8.8
migration set, complete baseline data, and seeder idempotence on PHP 8.4 and
MySQL 8.4. It was a clean database rebuild inside an existing application. It
did not create a new Laravel application or verify a new Composer installation
of YARM. The row counts were:

| Table | Rows |
| --- | ---: |
| `roles4users` | 9 |
| `identifier_types` | 15 |
| `languages` | 121 |
| `statuses` | 5 |
| `styles` | 17 |
| `types` | 31 |
| `formats` | 34 |
| `genres` | 32 |
| `groups` | 1 |
| `roles` | 13 |
| `places` | 1234 |
| `licenses` | 33 |

Native Ubuntu, Windows/WSL2, and Docker installations were tested for their
guides; see the tested-setup sections of
[Installing on Ubuntu](installation/ubuntu.md#tested-setup),
[Installing on Windows](installation/windows.md#tested-setup), and
[Installing with Docker](installation/docker.md#tested-setup).

**Audit test, 28 September 2026.** Followed [Installation](INSTALLATION.md)
from a new, empty Laravel application.

| Item | Version |
| --- | --- |
| Operating system | Ubuntu 24.04.4 LTS (under WSL2 on Windows 11) |
| PHP | 8.3.6 |
| Laravel | 12.69.2 (from `composer create-project laravel/laravel:^12`) |
| Composer | 2.7.1 |
| Database | SQLite |
| Node.js | Not installed |
| YARM | `master` at commit `ca0bed4` |
| Web server | `php artisan serve` |

| Step | Result |
| --- | --- |
| `composer require yarm/yarm` (as documented) | **Failed:** "Could not find package yarm/yarm". The package isn't published on Packagist yet |
| `composer config repositories.yarm vcs` with a local copy of the repository, then `composer require yarm/yarm:dev-master` | Worked |
| `php artisan yarm:install` | Worked |
| Remove Laravel's default `/` route | Done by hand, as the guide says |
| `php artisan migrate` | Worked (32 YARM migrations) |
| `php artisan db:seed --class='Database\Seeders\YarmDatabaseSeeder'` | Worked |
| `php artisan yarm:create-admin` with `--password-env` | Worked: "Created administrator [admin@example.org]." |
| `php artisan about`, `route:list`, `yarm:assets` | Worked |
| Open `/` and `/login` in a browser | Both pages load (HTTP 200) |
| Sign in as the administrator | Worked: redirected to `/home`, and the page shows a logout link |

**Not covered by this test:** Apache or Nginx, MySQL 8.4, PHP 8.4, optional
`YARM_*` settings, background imports, and a complete record-creation and
search workflow. Earlier v0.8.0 release testing covered MySQL 8.4, but that
evidence is separate from this WSL2/SQLite test. This test applies to YARM
commit `ca0bed4` and does not validate later changes. The Docker test-suite
evidence above covers PHP 8.4 without replacing the required clean-install
test. A current clean installation and the
[latest release](https://github.com/HVanUffelen/yarm/releases/latest)
must be covered by subsequent installation testing.

**Second clean-install test, 1 October 2026.** Followed
[Installation](INSTALLATION.md) from a new, empty Laravel application, this
time on PHP 8.4 and with a tagged YARM release.

| Item | Version |
| --- | --- |
| Operating system | Ubuntu 24.04 LTS (under WSL2 on Windows 11) |
| PHP | 8.4.26 |
| Laravel | 12.69.3 (from `composer create-project laravel/laravel:^12`) |
| Composer | 2.7.1 (prints deprecation notices on PHP 8.4, but works) |
| Database | SQLite |
| Node.js | Not installed |
| YARM | Release `v0.8.11` (commit `4deb09f`) |
| Web server | `php artisan serve` |

| Step | Result |
| --- | --- |
| `composer config repositories.yarm vcs` with a local copy of the repository, then `composer require yarm/yarm` | **Failed at first:** `phpoffice/phpspreadsheet` requires the PHP `gd` extension. After installing it, Composer installed the latest tagged release, `v0.8.11` |
| `php artisan yarm:install` | Worked: published the files and updated `bootstrap/providers.php`, the base controller, and the `User` model |
| Remove Laravel's default `/` route | Done by hand, as the guide says |
| `php artisan migrate` | Worked: all migrations ran, none pending |
| `php artisan db:seed --class='Database\Seeders\YarmDatabaseSeeder'` | Worked: all twelve reference-table row counts match the [v0.8.8 counts](#clean-install-test-record) above; one language row each for `dut` and `pap` |
| `php artisan yarm:create-admin` | Worked |
| Sign in as the administrator | Worked. The email address must be typed in lower case: on SQLite, the login compares it case-sensitively (reported to the maintainers; fixed in `v0.8.12`) |
| Import three sample records in MODS XML | Two were imported. One failed with an SQL error, because the import duplicate check uses `like binary`, which only MySQL supports (reported to the maintainers; fixed in `v0.8.12`) |
| Set the imported records to **Checked**, then `php artisan yarm:cleanup-importer-notes` | Worked: the dry run found two records, and the command removed their importer notes |

**Not covered by this test:** MySQL 8.4, Docker, native Ubuntu or Windows,
Apache or Nginx, background imports, and `php artisan yarm:assets` as a
separate step.

## Outside the current verification scope

YARM Core officially supports SQLite and MySQL 8.4 as its primary application
database. The following configurations have not yet been verified:

- MariaDB, PostgreSQL, and SQL Server as the primary YARM Core database
- MySQL versions other than 8.4
- Apache, and production configurations beyond the Nginx setup in the Ubuntu
  guide (for example HTTPS)

Optional packages may have separate requirements. In particular,
`yarm/icontxt` uses PostgreSQL for its own functionality, but this does not
establish PostgreSQL as a supported primary database for YARM Core.

WSL2 is the primary Windows installation path. Native Windows without WSL2 was
evaluated in work item #10 and is classified as experimental: it works, but it
needs more manual setup. Background imports and the scheduler were tested in
November 2026 with YARM `v0.8.49`, using Windows Task Scheduler instead of
systemd and cron. See [Installing on Windows](installation/windows.md).
