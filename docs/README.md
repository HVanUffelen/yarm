# YARM documentation

YARM stores bibliographic references and connects them to people, groups, keywords, identifiers, files, places, and related records. The web interface supports day-to-day cataloguing and searching. Administrators manage users, permissions, controlled vocabularies, imports, and installation settings. A token-authenticated HTTP API supports integrations.

## Start here

- [Installation](INSTALLATION.md) explains how to install YARM in a Laravel application and verify the result.
- [Installing on Ubuntu](installation/ubuntu.md) installs YARM on an Ubuntu 24.04 server with Nginx and SQLite or MySQL 8.4, step by step.
- [Installing on Windows](installation/windows.md) installs YARM on Windows through WSL2, step by step.
- [Installing with Docker](installation/docker.md) runs YARM with Docker Compose: Nginx, PHP 8.4-FPM, MySQL 8.4, and a queue worker.
- [Tutorial: your first records](user/tutorial.md) takes a new user through one complete workflow, from first login to an exported file.
- [Using YARM](user/README.md) explains the web interface task by task: first login, records, search, result lists, imports, exports, duplicates, and, for administrators, users, groups, controlled values, backups, and updates.
- [Administration](ADMINISTRATION.md) covers server-side administration: roles, reference data, storage, background work, backups, logs, and routine maintenance.
- [Reference data](REFERENCE_DATA.md) identifies required semantic rows and tables that may start empty.
- [Configuration](CONFIGURATION.md) lists the core environment settings and explains how Laravel configuration applies to YARM.
- [HTTP API](API.md) documents authentication, permissions, and the supported reference, search, lookup, file, and export endpoints, with an [OpenAPI description](openapi.yaml).
- [Updating YARM](installation/update.md) updates an installation step by step, with backup and rollback.
- [Removing YARM](installation/uninstall.md) removes a whole installation, or only YARM from a Laravel application.
- [Troubleshooting](troubleshooting.md) lists common problems with their symptoms, checks, and fixes.
- [Validating the installation guides](installation/validation.md) runs the Ubuntu and Docker guides automatically on a fresh system and gives a checklist for the platforms that can't be automated.
- [Upgrading](UPGRADING.md) gives a safe Composer-based deployment process.
- [Releasing](RELEASING.md) explains the versioning and automated GitLab release process.
- [Release verification](RELEASE_VERIFICATION.md) defines the evidence recorded for significant releases and contains reproducible historical results.
- [Presentation extensions](PRESENTATION_EXTENSIONS.md) documents the detail-view and citation-style registries for optional packages.
- [Import profile extensions](IMPORT_PROFILE_EXTENSIONS.md) documents source-profile registration for optional packages.
- [Package matrix](package-matrix.md) lists the known YARM packages, their Core compatibility, and their publication status.
- [Publishing an optional package](packages/release-workflow.md) is the release process for optional packages, with a [README template](packages/README-template.md) and a [verification record template](packages/verification-record-template.md).
- [Website plan](website-plan.md) describes the public YARM website: audiences, site map, content sources, and who maintains it.

## Detailed workflow references

- [Importer reference](../README_IMPORTER.md)
- [Queue worker setup](../README_QUEUE_WORKER.md)

## Core concepts

YARM calls a bibliographic record a **reference** or **ref**. A reference contains citation fields such as title, container title, year, edition, publisher, and language. Its type, status, style, genre, and format use controlled tables so that records stay consistent.

Names are stored once and connected to references with roles such as author, editor, or translator. Groups organize records into collections or research sets. Keywords describe subjects. Identifiers hold identifiers such as ISBNs or source-system IDs. Files can be attached to a reference and assigned a license. Parent-child links describe relationships between references when that feature is enabled.

Access is permission-based. The menus and actions visible to a user therefore depend on the assigned role and on installed optional packages.

## Documentation versions

The documentation on the default branch describes the current maintained code.
Evergreen guides use Composer constraints or unversioned installation commands
instead of naming the newest patch release. This prevents them from becoming
stale whenever a new release is tagged.

Exact YARM versions belong in the changelog, release notes, upgrade notes that
apply to a specific release, and reproducible historical reports. Use the
[latest release page](https://gitlab.phaidra.org/dlbt/yarmvl12/-/releases/permalink/latest)
when you need the current published version.

## Getting help

Report bugs and suggest features in the
[GitHub issues](https://github.com/HVanUffelen/yarm/issues). When reporting a
problem, include the YARM version, Laravel and PHP versions, the command or page
involved, and the relevant application log excerpt with secrets removed.

Don't report security problems there; see [Security](../README.md#security).
