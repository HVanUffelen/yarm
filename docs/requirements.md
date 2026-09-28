# YARM Core requirements

This page lists what YARM Core needs in order to run. Every item links back to the
file it comes from, so you can check it yourself.

It is the technical baseline for the installation guides, prepared for work
item #5. If you change a
requirement in the code, update this page in the same merge request.

*Last reviewed: 28 September 2026, against `master` at commit `405f383` (release 0.8.4).*

## How to read this page

Each requirement has one of three statuses:

- **Verified**: confirmed by installing YARM in a clean environment.
- **Declared**: stated in package metadata or code, but not yet confirmed by a clean install.
- **Open**: unclear or contradictory. It needs a decision from the maintainers (see
  [project status](project-status.md#decisions-needed-from-maintainers)).

*Verified* means verified in the one clean-install test recorded so far (see
[Clean-install test record](#clean-install-test-record)). More platforms will be
tested in the Docker, Ubuntu, and Windows installation work items.

## At a glance

| What | Requirement | Status |
| --- | --- | --- |
| PHP | 8.4 or newer (docs, and used in production) / 8.3 or newer (`composer.json`). Installation works on 8.3.6. | **Open** |
| Laravel | 12 | Verified (12.69.2) |
| Composer | Version 2. The minimum version isn't stated. | Verified (2.7.1) |
| Database | SQLite | Verified |
| Database | MySQL 8.4 | Declared |
| Web server | Any server Laravel supports | Declared (only `php artisan serve` tested) |
| Node.js | Not needed for installation | Verified |
| Node.js | Version for rebuilding frontend assets isn't stated | **Open** |
| Getting the package | Packagist: not published yet. Composer VCS repository: works | **Open** / Verified |
| Queue worker | Only needed for background imports | Declared |
| Scheduler (cron) | Not needed by YARM Core | Declared |

## PHP

YARM needs **PHP 8.4 or newer**, according to the README and the installation
guide. However, `composer.json` allows **PHP 8.3**.

In the clean-install test, YARM installed on **PHP 8.3.6**, and an administrator
could sign in. That shows the installation works on 8.3, not that every
feature does. The maintainers' production server runs PHP 8.4, so **8.4 is
the safe choice**. Whether 8.3 stays allowed is still open (see
[decision 2](project-status.md#decisions-needed-from-maintainers)).

Sources: [`README.md`](../README.md), [`docs/INSTALLATION.md`](INSTALLATION.md),
[`composer.json`](../composer.json) (`"php": "^8.3"`).

### PHP extensions

YARM itself requires these extensions:

| Extension | Why YARM needs it |
| --- | --- |
| `dom` | Reading and writing XML (MODS, MARC) |
| `intl` | Language and locale handling |
| `libxml` | XML parsing |
| `simplexml` | XML parsing |
| `xsl` | MARC-to-MODS conversion stylesheets |
| `zip` | Word and spreadsheet exports |

All six were present in the clean-install test. What happens when one of them
is missing hasn't been tested.

Laravel 12 also needs its usual extensions (for example `mbstring`, `openssl`,
`pdo`, `tokenizer`, `ctype`, `fileinfo`, `curl`), plus the PDO driver for
your database: `pdo_sqlite` or `pdo_mysql`.

Source: `require` section of [`composer.json`](../composer.json).

## Framework and libraries

These are installed automatically by Composer. You don't need to install them
yourself.

| Package | Version | Used for |
| --- | --- | --- |
| `laravel/framework` | ^12.0 | The application framework |
| `laravel/sanctum` | ^4.2 | API tokens for the HTTP API |
| `guzzlehttp/guzzle` | ^7.10 | Looking up name authorities (such as VIAF) and validating links |
| `phpoffice/phpspreadsheet` | ^5.1 | Spreadsheet import and export |
| `phpoffice/phpword` | ^1.4 | Word export |
| `elibyy/tcpdf-laravel` | ^11.5 | PDF export |
| `smalot/pdfparser` | ^2.12 | Reading text from uploaded PDFs |
| `balping/json-raw-encoder` | ^1.0 | Declared, but no direct use found in YARM's code |

Source: [`composer.json`](../composer.json).

## Database

YARM Core supports two databases:

- **SQLite**: the simplest option. Good for trying YARM out, personal use, and
  small installations.
- **MySQL 8.4**: recommended for larger, multi-user production installations.

Laravel can also connect to MariaDB, PostgreSQL, and SQL Server, but YARM
doesn't document support for any of them. Treat them as **unsupported** until the
maintainers decide otherwise. It is also unknown whether older MySQL versions
(such as 8.0) work.

Optional packages can have their own database requirements.

Sources: [`docs/INSTALLATION.md`](INSTALLATION.md);
[`tests/Feature/DatabaseCompatibilityTest.php`](../tests/Feature/DatabaseCompatibilityTest.php)
runs against whichever database is configured. There's no record of which
databases it has been run on.

## Web server and file permissions

Any web server that Laravel supports will work. No specific Apache or Nginx
setup has been documented or tested yet.

The web-server user must be able to write to:

- `storage/`
- `bootstrap/cache/`
- the upload disk configured for YARM

Don't make these folders world-writable.

Source: [`docs/INSTALLATION.md`](INSTALLATION.md#file-permissions).

## Installing without Packagist

The documented Packagist installation command currently fails; installation
from a configured VCS repository remains possible.

The installation guide uses `composer require yarm/yarm`. That needs the
package to be published on Packagist, which hasn't happened yet, so the
command fails with "Could not find package yarm/yarm". This is a
**publication-readiness gap**, not a problem with YARM itself. Composer can
install YARM straight from its Git repository if you add that repository to
the Laravel app first:

```bash
composer config repositories.yarm vcs <repository-url>
composer require yarm/yarm:dev-master
```

Replace `<repository-url>` with the address of the YARM Git repository (or a
local copy of it). `dev-master` installs the latest `master`. To install a
release instead, use its version number, for example `yarm/yarm:0.8.4`.

| Install method | Status |
| --- | --- |
| `composer require yarm/yarm` from Packagist | Not available yet: the package isn't published |
| Composer VCS repository, from a local copy of the repository | Verified (clean-install test) |
| Composer VCS repository, from the GitLab URL | Not yet tested; it only works for outside users if the repository is public |

Publishing on Packagist is still needed before release (see
[decision 1](project-status.md#decisions-needed-from-maintainers)).

Source: the clean-install test.

## System tools

These programs need to be on the server or computer where you install YARM:

| Tool | Why it's needed | Status |
| --- | --- | --- |
| PHP command line (`php`) | Runs Composer and `php artisan` | Verified |
| Composer 2 | Installs YARM and its libraries | Verified (2.7.1) |
| `unzip`, or PHP's `zip` extension | Composer uses it to unpack downloaded packages | Verified (both were present) |
| `git` | Only needed when installing YARM straight from a Git repository instead of Packagist | Verified (used in the clean-install test) |
| `systemd`, or another process manager | Only needed to keep the queue worker running for background imports | Declared |

You don't need Node.js or npm unless you rebuild the frontend assets (see
below).

Source: the clean-install test, and the
[queue worker guide](../README_QUEUE_WORKER.md).

## Background services

**Queue worker.** Needed only if background imports are switched on
(`YARM_BACKGROUND_IMPORTS=true`). The worker must run continuously. The repository
includes an example systemd service in
[`src/stubs/yarm-queue.service.stub`](../src/stubs/yarm-queue.service.stub).
Setup is described in the [queue worker guide](../README_QUEUE_WORKER.md).

**Scheduler.** YARM Core doesn't register any scheduled tasks, so no cron job is
needed for Core itself. Optional packages may add their own.

## Frontend assets and Node.js

YARM ships with its JavaScript and CSS already built. **A normal installation
doesn't need Node.js.** This is verified: the clean-install test ran on a
machine without Node.js. After installing or updating, publish the assets with
`php artisan yarm:assets`.

Node.js is only needed if you want to change and rebuild the frontend. The
build uses Laravel Mix 6 (see [`src/root/package.json`](../src/root/package.json)).
No Node.js version is stated.

## Artisan commands

YARM adds these commands to Laravel's `php artisan`:

| Command | What it does | When you use it |
| --- | --- | --- |
| `yarm:install` | Publishes YARM's config, migrations, seeders, views, and assets into the Laravel app | Once, when installing |
| `yarm:create-admin` | Creates an administrator account (there are no default credentials) | Once, when installing |
| `yarm:assets` | Refreshes the built JavaScript and CSS for YARM and installed packages | After every update |
| `yarm:pdf-readable:recheck` | Re-checks whether stored PDFs contain readable text | Maintenance |
| `yarm:cleanup-importer-notes` | Removes temporary importer notes from references that have been checked | Maintenance |
| `yarm:languages:sync-locale` | Reports or creates database languages from YARM's list of locales | Maintenance |
| `yarm:languages:audit-legacy-locale` | Reports old language entries that YARM's locale list doesn't cover | Maintenance |
| `yarm:review-title-languages` | Fills in missing title languages using Elasticsearch. **Needs the Elasticsearch package.** | Maintenance |

`yarm:install`, `yarm:create-admin`, and `yarm:assets` ran successfully in the
clean-install test. The maintenance commands haven't been run yet.

Besides copying files, `yarm:install` changes these files in the Laravel app:

- `bootstrap/providers.php`: registers `App\Providers\YarmHostAppServiceProvider`
- `app/Http/Controllers/Controller.php`: makes it extend Laravel's base controller
- `app/Models/User.php`: adds YARM's `Users4Yarm` trait

It also writes `yarm-queue.service.example` to the app's root folder.

Source: [`src/Console/`](../src/Console/), and the clean-install test output.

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

  It runs 12 seeders. The slowest, `PlacesSeeder`, took about 2 seconds on
  SQLite. This seeder doesn't create a user. Use `yarm:create-admin` for that.

Sources: [`src/database/migrations/`](../src/database/migrations/),
[`src/database/seeders/`](../src/database/seeders/).

## Configuration

YARM reads its settings from the Laravel application's `.env` file. All YARM
settings start with `YARM_` and have sensible defaults, so a first installation
only needs Laravel's own basics: `APP_URL`, the database settings, and mail.

What each setting means is explained in [Configuration](CONFIGURATION.md). An
example file is in [`src/stubs/yarm.env.example`](../src/stubs/yarm.env.example).
For reference, these are the settings YARM reads:

- **Site identity:** `YARM_SYS_NAME`, `YARM_SYS_TITLE`, `YARM_SYS_ORGANISATION`,
  `YARM_SYS_ADMINISTRATOR`
- **Mail:** `YARM_MAIL_MAILER`, `YARM_MAIL_FROM_ADDRESS`, `YARM_MAIL_FROM_NAME`
- **Storage:** `YARM_DB_CONNECTION`, `YARM_STORAGE_DISK`, `YARM_UPLOADS_DISK`,
  `YARM_UPLOADS_ROOT`, `YARM_UPLOAD_FILES`, `YARM_UPLOAD_FILETYPES`
- **Features:** `YARM_GROUPS`, `YARM_PARENTS_CHILDREN`, `YARM_VIAF`,
  `YARM_COMMENTS`, `YARM_LOGIN_OBLIGATORY`, `YARM_CORE`, `YARM_CORE_GROUPS`,
  `YARM_BACKGROUND_IMPORTS`, `YARM_ADMINNAMES_RESTRICTED`
- **Defaults and display:** `YARM_STANDARD_GROUP`, `YARM_STANDARD_CITATION_FORMAT`,
  `YARM_STANDARD_SORTORDER`, `YARM_SHOW_MODAL_NAMES`, `YARM_FILTERRESULTS_BY`
- **Limits:** `YARM_MAXIMUM_EXPORT`, `YARM_MAXIMUM_IMPORT`, `YARM_MAXIMUM_FULLTEXT`,
  `YARM_MAXIMUM_ADD_REMOVE_GROUPS`

Source: [`src/config/yarm.php`](../src/config/yarm.php).

## Licences

- **YARM itself:** MIT. See [`LICENSE`](../LICENSE).
- **Bundled third-party files:** the browser JavaScript bundle (jQuery, Bootstrap,
  Select2 and others, all under permissive licences), the Nunito font (SIL Open
  Font License 1.1), and the Library of Congress MARC-to-MODS stylesheet. Details
  are in [`THIRD_PARTY_NOTICES.md`](../THIRD_PARTY_NOTICES.md) and
  [`licenses/`](../licenses/).
- **Composer dependencies:** installed separately. Each carries its own licence.

## Clean-install test record

**Test 1: 28 September 2026.** Followed [Installation](INSTALLATION.md) from a
new, empty Laravel application.

| Item | Version |
| --- | --- |
| Operating system | Ubuntu 24.04.4 LTS (under WSL2 on Windows 11) |
| PHP | 8.3.6 |
| Laravel | 12.69.2 (from `composer create-project laravel/laravel:^12`) |
| Composer | 2.7.1 |
| Database | SQLite |
| Node.js | Not installed |
| YARM | `master` at commit `ca0bed4` (later commits up to `405f383` change only documentation) |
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

**Not covered yet:** a real web server (Apache or Nginx), MySQL, PHP 8.4, the
optional `YARM_` settings, background imports, and a complete user workflow
(creating and finding a reference). Those will be tested in the installation
work items.

## Not supported or not yet checked

To avoid surprises, these are **not** covered by the requirements above:

- MariaDB, PostgreSQL, SQL Server
- MySQL versions other than 8.4
- Native Windows without WSL2 (not yet decided)
- Any specific Apache or Nginx configuration
