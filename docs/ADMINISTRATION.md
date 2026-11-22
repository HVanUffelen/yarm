# Administering YARM

This page covers server-side administration. For the administrator tasks in
the web interface (approving users, roles, groups, and controlled values), see
[Users and groups](user/admin-users.md) and
[Controlled values](user/admin-tables.md).

## Administrator responsibilities

An administrator maintains accounts and roles, controlled vocabularies, storage, imports, queues, backups, and application updates. Use individual administrator accounts and keep the number of administrators small.

## Users and roles

YARM seeds these role families:

- **Admin** has system-wide administration access.
- **Author/Editor** roles can create and edit records within all records, their own records, or their groups.
- **Editor** roles can edit records within all records, their own records, or their groups.
- **Guest** provides limited interactive access.
- **Website** supports restricted website-oriented access.

The actual permission flags stored with a role determine what its users can do. Review a role before assigning it, especially permissions for user administration, deletion, imports, bulk actions, and controlled tables.

Create the first administrator with `php artisan yarm:create-admin`. Other users register themselves and get the Guest role; an administrator then assigns their role, groups, and enabled state in the Users table. The web interface has no button to create users or set passwords. See [Users and groups](user/admin-users.md). Disable an account when access must stop. Disabled users cannot obtain or continue using API tokens.

## Controlled tables

The administration menu exposes tables used throughout cataloguing, including formats, genres, groups, identifier types, languages, places, bibliographic name roles, record statuses, citation styles, and publication types. Optional packages can add more tables.

Before changing or deleting a value, check whether existing references use it. Prefer adding a clear new value and migrating records deliberately over silently changing the meaning of an established value.

The initial statuses are **Checked**, **Imported**, **Denied**, **Updated by importer**, and **Auto-checked**. Their exact use should be documented in the installation's editorial policy.

Numeric IDs in controlled tables are local database keys. Configuration and packages identify meanings by stable names, language codes, or user-role slugs. See [Reference data](REFERENCE_DATA.md) for the complete table matrix, minimum semantic rows, and maintenance guidance.

## Groups and editorial scope

Groups can represent collections, projects, sources, or review queues. Group-scoped roles restrict users to records connected with their groups. Establish a naming policy before importing large datasets, and verify that every configured default or import group already exists.

## Imports

Test new import profiles with a small representative file. Confirm field mappings, name handling, groups, identifiers, duplicate decisions, and language values before a full run. Keep the source input and import summary until the result has been reviewed.

Large imports should use a queue worker. Monitor failed jobs and application logs, and restart workers after deployments:

```bash
php artisan queue:restart
php artisan queue:failed
```

See the [importer reference](../README_IMPORTER.md) and [queue worker guide](../README_QUEUE_WORKER.md).

## Upload storage

YARM stores uploads on the disk selected by `YARM_UPLOADS_DISK`, below `YARM_UPLOADS_ROOT`. The defaults are the Laravel `local` disk and `YARMDBUploads`.

The web-server and queue-worker users need read/write access to the same storage. When using containers or multiple servers, ensure that web requests and workers see the same persistent volume. Do not store irreplaceable files only in an ephemeral container filesystem.

Allowed filename extensions are controlled by `YARM_UPLOAD_FILETYPES`. An extension allowlist is only one layer of protection; configure web-server download headers, malware scanning, storage isolation, and size limits according to the deployment's security requirements.

## Backups

A complete backup includes:

- the MySQL database;
- the configured uploads disk and root;
- the host application's `.env`, stored securely;
- application-specific configuration and published customizations;
- `composer.lock` and the deployed source revision.

Regularly test a restore in a separate environment. Database and upload backups should represent the same point in time so file records do not become detached from their content.

## Logs and troubleshooting

Laravel writes application errors to the configured log channel, commonly `storage/logs/laravel.log`. Start troubleshooting with:

```bash
php artisan about
php artisan route:list --path=yarm
php artisan route:list --path=api
php artisan optimize:clear
```

Common problems, with their symptoms, checks, and fixes, are listed in [Troubleshooting](troubleshooting.md).

If configuration changes appear to have no effect, clear and rebuild the configuration cache. For failed background work, inspect `php artisan queue:failed` and the queue service logs. For uploads, verify disk configuration, directory permissions, free space, and whether both the web and worker processes use the same path.

## PDF text checks

The built-in readable-PDF check uses the Composer PDF parser. It can optionally try Poppler's `pdftotext` first when the related package and system tool are installed. Recheck existing file flags in preview mode, then apply after reviewing the result:

```bash
php artisan yarm:pdf-readable:recheck
php artisan yarm:pdf-readable:recheck --apply
```

Use `--ref-id` or `--file-id` for a targeted run.

## Localization

Package translations use `src/lang/yarm_<locale>.json`. Published application overrides live in `lang/yarm_<locale>.json`. Keep overrides limited to local wording so package updates can add new keys cleanly.

## Optional packages

Optional YARM packages can add menus, commands, tables, routes, services, and configuration. Read the add-on's README before installing it. Keep organization- or project-specific integrations in an add-on so the core installation remains reusable.
