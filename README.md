# YARM

[![Latest YARM release](https://gitlab.phaidra.org/dlbt/yarmvl12/-/badges/release.svg)](https://gitlab.phaidra.org/dlbt/yarmvl12/-/releases/permalink/latest)

YARM is a Laravel-based reference manager for describing, organizing, searching, importing, and exporting bibliographic records. It supports controlled vocabularies, people and their roles, groups, keywords, identifiers, file attachments, and relationships between records.

## Documentation

- [Documentation overview](docs/README.md)
- [Reference-data requirements](docs/REFERENCE_DATA.md)
- [Changelog](CHANGELOG.md)
- [Installation](docs/INSTALLATION.md)
- [User guide](docs/USER_GUIDE.md)
- [Administration](docs/ADMINISTRATION.md)
- [Configuration](docs/CONFIGURATION.md)
- [HTTP API](docs/API.md)
- [Upgrading](docs/UPGRADING.md)
- [Releasing](docs/RELEASING.md)
- [Presentation extension packages](docs/PRESENTATION_EXTENSIONS.md)
- [Import profile extension packages](docs/IMPORT_PROFILE_EXTENSIONS.md)

Detailed workflow documentation:

- [Imports](README_IMPORTER.md)
- [Queue worker](README_QUEUE_WORKER.md)
- [Catalog-import bulk review](https://gitlab.phaidra.org/dlbt/yarmcatalogimport/-/blob/master/BULK_REVIEW.md) (optional package)

## Quick start

YARM requires PHP 8.4 or newer, Laravel 12, Composer, and the PHP DOM, Intl, LibXML, SimpleXML, XSL, and ZIP extensions. Core supports both SQLite and MySQL 8.4. SQLite is suitable for evaluation, personal installations, and smaller deployments. MySQL remains the recommended choice for larger multi-user production installations.

Install it in a Laravel 12 application:

```bash
composer require yarm/yarm
php artisan yarm:install
php artisan migrate
php artisan db:seed --class='Database\Seeders\YarmDatabaseSeeder'
php artisan yarm:create-admin
```

Configure the database and application URL in the host application's `.env` before running migrations. A fresh Laravel application's generated SQLite configuration can be used directly once its database file exists. YARM uses the host `.env`; it does not need or load a package-local environment file.

Open the application URL and sign in with the administrator account created by `yarm:create-admin`. See the [installation guide](docs/INSTALLATION.md) for the complete setup and production checklist.

## Optional packages

YARM can be extended with separately installed packages for features such as comments, authority administration, bookshelf views, visualizations, service tools, repository integration, and iConTxt workflows. The core works without those packages. Each add-on documents its own dependencies and configuration.

Extension service providers register deployment-owned configuration with
`ExtensionRegistry::installerPublisher()` and force-safe runtime files with
`ExtensionRegistry::assetPublisher()`. Deployments can therefore install new
configuration without overwriting it and refresh all installed package assets
without maintaining a package list:

```bash
php artisan yarm:install
php artisan yarm:assets
```

## License

YARM is released under the [MIT License](LICENSE).
