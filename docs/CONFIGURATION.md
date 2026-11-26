# Configuring YARM

YARM is a Laravel package and uses the host application's configuration system. It reads the host root `.env`; it does not load a second `.env` from the package directory.

Copy only required overrides from [`src/stubs/yarm.env.example`](../src/stubs/yarm.env.example) into the host `.env`. The published PHP configuration is `config/yarm.php`.

After changing production environment values, rebuild Laravel's cached configuration:

```bash
php artisan optimize:clear
php artisan config:cache
```

## Application identity

| Environment variable | Default | Purpose |
| --- | --- | --- |
| `YARM_SYS_NAME` | `yarm` | Short system name; also influences YARM route naming and URL prefixes. Use a simple lowercase value. |
| `YARM_SYS_TITLE` | `YARM` | Human-readable application title. |
| `YARM_SYS_ORGANISATION` | empty in the example | Owning organization shown in the interface. |
| `YARM_SYS_ADMINISTRATOR` | YARM mail address, Laravel mail address, or empty | Optional public or operational contact address. Registration and error notifications are disabled when no address is configured. |

## Storage and uploads

| Environment variable | Default | Purpose |
| --- | --- | --- |
| `YARM_STORAGE_DISK` | Laravel `FILESYSTEM_DISK` or `local` | General YARM filesystem disk override. |
| `YARM_UPLOADS_DISK` | YARM storage disk | Filesystem disk used for attachments. |
| `YARM_UPLOADS_ROOT` | `YARMDBUploads` | Directory below the selected upload disk. |
| `YARM_UPLOAD_FILES` | `true` | Enables file upload features. |
| `YARM_UPLOAD_FILETYPES` | common document, image, archive, audio, and video extensions | Comma-separated allowed extensions. |

Define custom or remote disks in the host application's `config/filesystems.php`. Verify that the web process and queue workers can access the same disk.

## Features and defaults

| Environment variable | Default | Purpose |
| --- | --- | --- |
| `YARM_LOGIN_OBLIGATORY` | `true` | Requires authentication for the configured application experience. |
| `YARM_GROUPS` | `true` | Enables group-related features. |
| `YARM_PARENTS_CHILDREN` | `true` | Enables relationships between references. |
| `YARM_VIAF_ENABLED` | set by `yarm:install` | Switches VIAF lookups on or off: the name-details editor (the pencil button next to each person in the reference form), the "New name modal" user setting, authority lookups during imports, and their automatic retries. New installations choose during `yarm:install` (default off); change it with `php artisan yarm:configure-viaf on` or `off`, not by editing `.env`, so the budget folder and scheduler are prepared. When missing, the older `YARM_VIAF` is used, and when both are missing, VIAF is on. See [VIAF lookups](INSTALLATION.md#viaf-lookups-optional). |
| `YARM_VIAF` | `true` | Older name of `YARM_VIAF_ENABLED`, still read when `YARM_VIAF_ENABLED` is missing. |
| `YARM_VIAF_BUDGET_PATH` | `storage/app/yarm/viaf/budget.json`, or `/var/lib/yarm/viaf/budget.json` if that file exists | Absolute path of the file in which YARM counts its VIAF requests. Set only when several applications on one server share one file, with `yarm:configure-viaf on --ledger=...`. See [Several applications on one server](INSTALLATION.md#several-applications-on-one-server). |
| `YARM_GND_FIRST_ENABLED` | `false` | Switches GND lookups on or off (from v0.8.61). Change it with `php artisan yarm:configure-gnd on` or `off`, not by editing `.env`, so the folder and the scheduler are prepared. See [GND lookups](INSTALLATION.md#gnd-lookups-optional). |
| `YARM_GND_LEDGER` | `storage/app/yarm/gnd/requests.json` | Absolute path of the file in which YARM counts its GND requests. Set it with `yarm:configure-gnd on --ledger=...` when several applications on one server share one file. |
| `YARM_GND_REQUESTS_PER_MINUTE` | `60` | Maximum GND requests per minute, from 1 to 6000. Set it with `yarm:configure-gnd keep --requests-per-minute=...`. |
| `YARM_BACKGROUND_IMPORTS` | `false` | Allows imports to run in the background. Background imports are offered only when this is `true`, the queue connection is not `sync`, and the import-run table exists; with the `database` queue, the `jobs` table must also exist. See [Queue configuration](#queue-configuration). |
| `YARM_STANDARD_GROUP` | `YARM` | Default group name; the group must exist. |
| `YARM_STANDARD_CITATION_FORMAT` | `YARM_SYS_NAME` if it is set in `.env`, otherwise `YARM` | Default citation/output style name. |
| `YARM_DEFAULT_LANGUAGE` | `eng` | Default source-language code for new user options. The code must exist in `languages`. |
| `YARM_DEFAULT_TARGET_LANGUAGE` | `ger` | Default target-language code for new user options. The code must exist in `languages`. |
| `YARM_DEFAULT_EXPORT_FORMAT` | `PDF` | Default export-format name for new user options. The name must exist in `formats`. |
| `YARM_DEFAULT_VIEW_STYLE` | `YARM` | Default reference-view style name for new user options. The name must exist in `styles`. |
| `YARM_DEFAULT_LICENSE` | `All rights reserved` | Default licence name for new files and identifiers. The name must exist in `licenses`. |
| `YARM_STANDARD_SORTORDER` | `author,title,container,year,edition` | Default ordered list of sort fields. |
| `YARM_SHOW_MODAL_NAMES` | `false` | Controls the modal name-entry experience. |
| `YARM_FILTERRESULTS_BY` | common citation fields | Comma-separated fields offered for result filtering. |

Laravel's environment parser accepts `true` and `false` as booleans. Keep comma-separated values quoted when spaces or shell-sensitive characters are present.

Use names and language codes for reference-data defaults so configuration can
move between installations with different numeric IDs. Do not put numeric
reference-data IDs in configuration.

## Limits

| Environment variable | Default | Purpose |
| --- | --- | --- |
| `YARM_MAXIMUM_EXPORT` | `1000` | Maximum records in one export. |
| `YARM_MAXIMUM_IMPORT` | `100` | Threshold or maximum used by import workflows. |
| `YARM_MAXIMUM_FULLTEXT` | `50` | Maximum full-text result workload. |
| `YARM_MAXIMUM_ADD_REMOVE_GROUPS` | `250` | Maximum records in one bulk group operation. |

Choose limits that fit PHP memory, request timeouts, queue capacity, and the expected data volume. Test large operations before raising them in production.

## Database and mail

YARM uses the normal Laravel `DB_*` and `MAIL_*` settings by default. These optional aliases let a host application override them specifically for YARM configuration:

```dotenv
YARM_DB_CONNECTION=mysql
YARM_MAIL_MAILER=smtp
YARM_MAIL_FROM_ADDRESS=bibliography@example.org
YARM_MAIL_FROM_NAME="YARM"
```

The named connection and mailer must exist in the host application's Laravel configuration.

YARM core supports `sqlite` and `mysql` connections. SQLite is suitable for
evaluation, personal installations, and smaller deployments; MySQL 8.4 is
recommended for larger multi-user production installations. The host
application's default `DB_CONNECTION` must point to the database that should
receive YARM's schema when running `php artisan migrate`.

`YARM_DB_CONNECTION` selects YARM's runtime connection but does not redirect
Laravel's schema migrations. Optional packages can have narrower database
support and document their requirements separately.

## Queue configuration

For background imports, set `YARM_BACKGROUND_IMPORTS=true` and use Laravel's queue settings. A database-backed example is:

```dotenv
YARM_BACKGROUND_IMPORTS=true
QUEUE_CONNECTION=database
```

Run migrations and operate a persistent worker as described in the [queue worker guide](../README_QUEUE_WORKER.md).

## Import configuration

Import profiles, mappings, duplicate checks, and post-import behavior live in the published `config/yarm-import.php`. See the [importer reference](../README_IMPORTER.md). Treat source-specific profiles as deployment configuration and test them before production imports.

## Optional packages

Optional packages add their own environment variables and configuration files. Their settings are not part of the core contract. Follow each installed package's README and avoid adding its credentials to the public core environment example.