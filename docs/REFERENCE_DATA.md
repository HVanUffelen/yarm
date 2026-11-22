# Reference data

YARM stores controlled values in database tables. The table structures are
part of the required schema and must always be created by the migrations. The
rows can be installation-specific: numeric IDs are local database keys and do
not identify a meaning across installations.

Core resolves semantic values by stable keys:

- `languages` by ISO language code;
- `roles4users` by slug; and
- statuses, contributor roles, identifier types, record types, genres,
  licences, formats, and styles by name.

Names, codes, and slugs used by configuration or an installed package must
therefore exist, but their numeric IDs may be different in every database.

## Fresh installations

For a supported fresh installation, run the complete YARM seeder after the
migrations:

```bash
php artisan migrate
php artisan db:seed --class='Database\Seeders\YarmDatabaseSeeder'
```

The aggregate seeder runs all 12 reference-data seeders. They are additive and
idempotent: each seeder finds existing rows case-insensitively by its stable
key, preserves the existing row and its ID, and inserts only missing values.
They do not create a user; use `php artisan yarm:create-admin` afterwards.

Seeding the complete baseline is recommended even when an installation plans
to maintain its own vocabularies. It gives Core and installed packages the
semantic rows expected by their default configuration. Administrators can
disable unused values where a table supports that field.

## Which tables need rows

The following matrix describes Core. Optional packages and local import
profiles may require additional rows.

| Table | Stable key | Can start empty? | Core requirement or consequence |
| --- | --- | --- | --- |
| `roles4users` | `slug` | No | `admin` is required by `yarm:create-admin`; `guest` is required when self-registration and approval are enabled. The other seeded slugs provide the standard permission profiles but may be replaced by locally managed roles. |
| `languages` | `code` | No | The configured defaults must exist. The supplied defaults are `eng` and `ger`. Record editing, user options, imports, and language display need the relevant codes. |
| `statuses` | `name` | No | Core workflows use `Checked`, `Imported`, and `Denied`. `Updated by importer` and `Auto-checked` are required when those import and automatic-review paths are used. |
| `roles` | `name` | No | Contributor entry and display require the roles used by records and workflows. The standard workflows use `author`, `editor`, `illustrator`, `preface/postface`, and `translator`. |
| `identifier_types` | `name` | No | Core identifier handling uses `PID`, `PID-TEI XML`, `DOI`, `urn`, and `url`; imports may require more types. |
| `types` | `name` | No | Record creation and package workflows require their configured publication types. Standard workflows use `Book Whole`, `Book Chapter`, and `Journal Article`. |
| `licenses` | `name` | No | File and identifier defaults require the configured licence. The supplied default is `All rights reserved`. |
| `formats` | `name` | No | User export options require the configured export format. The supplied default is `PDF`. |
| `styles` | `name` | No | Reference presentation requires the configured view style. The supplied default is `YARM`. |
| `genres` | `name` | Yes | It may be empty when genre classification and every genre-based import mapping are unused. Every genre named by an active workflow must exist. |
| `groups` | `name` | Conditionally | It may be empty only when group features are disabled with `YARM_GROUPS=false` and no package or import uses groups. Otherwise the configured `YARM_STANDARD_GROUP` (default `YARM`) and every referenced group must exist. |
| `places` | name and country | Yes | Core can run without seeded places. The table may be filled locally; an empty table limits place lookup and geographic normalization. |

An empty optional vocabulary does not remove its schema requirement. All
tables in the matrix and their relation tables must still be created by the
normal migrations.

## Configuration and package requirements

Configuration must use semantic values, for example `eng`, `PDF`, and
`All rights reserved`. Numeric reference-data IDs are installation-specific
and must not be used in configuration.

Before enabling a package or import profile, list the semantic rows it uses
and confirm that they exist in the target installation. A package may extend
the Core baseline. Missing rows should be added with their stable key; do not
copy an ID from a development or production database.

## Existing installations

Back up the database before planned reference-data maintenance. Inspect the
existing names, codes, slugs, and relationships before making changes. Do not
renumber rows to match seed files and do not change the meaning of an existing
row merely to obtain a familiar ID.

The current seeders can add missing baseline rows without changing matched
rows, but they are not a cleanup or deduplication tool. Review their source and
the target database before choosing to run them on an established
installation. Resolve duplicate stable keys deliberately because Core uses the
first matching ID in database order.

Core caches semantic lookups. After approved direct database maintenance,
clear application caches before serving requests:

```bash
php artisan optimize:clear
php artisan config:cache
```

Direct database changes are not part of a routine YARM update. Normal
deployments should use migrations for schema changes and the administration
interface for controlled values.

## Auditing publication installations

The bundled read-only fleet audit checks effective configuration, required
semantic rows, missing tables, and duplicate stable keys in the four standard
publication applications:

```bash
bash vendor/yarm/yarm/scripts/audit-yarm-publication-reference-data.sh
```

By default it checks `/var/www/removed-installation`, `/var/www/removed-installation`,
`/var/www/yarm4dev`, and `/var/www/removed-installation`. Pass absolute application paths
as arguments when the installations live elsewhere. Set
`YARM_AUDIT_VERBOSE=1` to print successful mappings. The script reads files
and performs database metadata and `SELECT` queries only; it does not run
migrations, seeders, or data-changing SQL.

Exit status `0` means every checked installation passed, `1` means at least
one installation needs a configuration or reference-data change, and `2`
means an audit could not complete.
