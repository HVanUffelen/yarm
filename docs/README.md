# YARM documentation

YARM stores bibliographic references and connects them to people, groups, keywords, identifiers, files, places, and related records. The web interface supports day-to-day cataloguing and searching. Administrators manage users, permissions, controlled vocabularies, imports, and installation settings. A token-authenticated HTTP API supports integrations.

## Start here

- [Installation](INSTALLATION.md) explains how to install YARM in a Laravel application and verify the result.
- [User guide](USER_GUIDE.md) covers searching, creating and editing records, files, relationships, imports, and exports.
- [Administration](ADMINISTRATION.md) covers accounts, roles, reference data, storage, background work, backups, and routine maintenance.
- [Configuration](CONFIGURATION.md) lists the core environment settings and explains how Laravel configuration applies to YARM.
- [HTTP API](API.md) documents authentication and the supported reference, search, lookup, and file endpoints.
- [Package developer guide](DEVELOPER_GUIDE.md) explains how optional packages integrate with YARM through registries, hooks, view slots, and replaceable services.
- [Upgrading](UPGRADING.md) gives a safe Composer-based deployment process.
- [Presentation extensions](PRESENTATION_EXTENSIONS.md) documents the detail-view and citation-style registries for optional packages.
- [Import profile extensions](IMPORT_PROFILE_EXTENSIONS.md) documents source-profile registration for optional packages.

## Detailed workflow references

- [Importer reference](../README_IMPORTER.md)
- [Queue worker setup](../README_QUEUE_WORKER.md)
- [Bulk review](../README_BULK_REVIEW.md)

## Core concepts

YARM calls a bibliographic record a **reference** or **ref**. A reference contains citation fields such as title, container title, year, edition, publisher, and language. Its type, status, style, genre, and format use controlled tables so that records stay consistent.

Names are stored once and connected to references with roles such as author, editor, or translator. Groups organize records into collections or research sets. Keywords describe subjects. Identifiers hold identifiers such as ISBNs or source-system IDs. Files can be attached to a reference and assigned a license. Parent-child links describe relationships between references when that feature is enabled.

Access is permission-based. The menus and actions visible to a user therefore depend on the assigned role and on installed optional packages.

## Getting help

When reporting a problem, include the YARM version, Laravel and PHP versions, the command or page involved, and the relevant application log excerpt with secrets removed. Package source and issue tracking are linked from `composer.json`.
