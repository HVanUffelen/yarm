# YARM

[![Latest YARM release](https://img.shields.io/github/v/tag/HVanUffelen/yarm?sort=semver&label=release)](https://github.com/HVanUffelen/yarm/tags)

YARM is a Laravel-based reference manager for describing, organizing, searching, importing, and exporting bibliographic records. It supports controlled vocabularies, people and their roles, groups, keywords, identifiers, file attachments, and relationships between records.

## Who it's for

YARM is for teams that build and maintain a shared bibliography, such as research projects and library or documentation services. Editors catalogue and review records in the web interface, administrators manage users, permissions, and controlled vocabularies, and other systems can connect through the HTTP API.

## Main features

- Create, edit, and review bibliographic records, called references, in a web interface
- Store each person once and link them to references with roles such as author, editor, or translator
- Organize records with groups, keywords, identifiers, and parent-child relationships, for example between a work and its translations
- Search with simple, advanced, and refined searches
- Import records with duplicate checks, in the foreground or in the background
- Export selected records as citations, structured bibliographic data, or documents
- Attach files with a licence to each reference
- Control access through roles and permissions
- Integrate other systems through a token-authenticated HTTP API

## Screenshots

The home page after signing in, with the most recent references:

![YARM home page with a list of references](docs/user/images/home-start.png)

A single reference with its details:

![YARM reference details page](docs/user/images/records-details.png)

## Supported environments

| Component | Supported |
| --- | --- |
| PHP | 8.4 or newer, with the DOM, GD, Intl, LibXML, SimpleXML, XSL, and ZIP extensions |
| Framework | Laravel 12 |
| Database | SQLite or MySQL 8.4 |
| Operating system | Linux; Windows through WSL2 (native Windows is experimental) |

SQLite is suitable for evaluation, personal installations, and smaller deployments. MySQL is recommended for larger multi-user production installations. Node.js is not needed for a normal installation, because YARM ships with its frontend assets already built.

Clean installations have been tested on an Ubuntu 24.04 server with Nginx and PHP-FPM, using both SQLite and MySQL 8.4, and on Ubuntu 24.04 under WSL2. Native Windows without WSL2 works, but it is experimental. A Docker Compose setup (Nginx, PHP 8.4-FPM, MySQL 8.4, and a queue worker) has been tested with Docker Desktop on Windows and Docker Engine on Linux. Step-by-step guides: [Installing on Ubuntu](docs/installation/ubuntu.md), [Installing on Windows](docs/installation/windows.md), and [Installing with Docker](docs/installation/docker.md).

The full list of requirements, and how each one was verified, is in [Requirements](docs/requirements.md).

## Quick start

Install YARM in a Laravel 12 application:

```bash
composer require yarm/yarm
php artisan yarm:install
php artisan migrate
php artisan db:seed --class='Database\Seeders\YarmDatabaseSeeder'
php artisan yarm:create-admin
```

`yarm:install` asks whether to enable optional VIAF lookups; the default is No. See [VIAF lookups](docs/INSTALLATION.md#viaf-lookups-optional).

Configure the database and application URL in the host application's `.env` before running migrations. A fresh Laravel application's generated SQLite configuration can be used directly once its database file exists. YARM uses the host `.env`; it does not need or load a package-local environment file.

Open the application URL and sign in with the administrator account created by `yarm:create-admin`. See the [installation guide](docs/INSTALLATION.md) for the complete setup and production checklist.

YARM is not yet published on Packagist, so `composer require yarm/yarm` does not work yet. Until it is, install YARM from its Git repository as described in [Installing without Packagist](docs/requirements.md#installing-without-packagist).

## Documentation

For users and administrators:

- [Documentation overview](docs/README.md)
- [Installation](docs/INSTALLATION.md)
- [Using YARM](docs/user/README.md) (task-based user and administrator guide)
- [Administration](docs/ADMINISTRATION.md) (server-side administration)
- [Configuration](docs/CONFIGURATION.md)
- [Reference data](docs/REFERENCE_DATA.md)
- [Updating YARM](docs/installation/update.md) and [Upgrading](docs/UPGRADING.md)
- [Removing YARM](docs/installation/uninstall.md)
- [Troubleshooting](docs/troubleshooting.md)
- [Imports](README_IMPORTER.md)
- [Queue worker](README_QUEUE_WORKER.md)
- [HTTP API](docs/API.md)

For developers and maintainers:

- [Developer guide](docs/DEVELOPER_GUIDE.md)
- [Presentation extension packages](docs/PRESENTATION_EXTENSIONS.md)
- [Import profile extension packages](docs/IMPORT_PROFILE_EXTENSIONS.md)
- [Package matrix](docs/package-matrix.md)
- [Releasing](docs/RELEASING.md)
- [Release verification](docs/RELEASE_VERIFICATION.md)
- [Changelog](CHANGELOG.md)

## Optional packages

YARM Core works on its own. Optional packages add features such as comments, name and keyword administration, bookshelves, visualizations, service tools, repository integration, and iConTxt workflows. The optional packages are private for now; the [package matrix](docs/package-matrix.md) lists them and their status. How packages extend YARM is described in the [developer guide](docs/DEVELOPER_GUIDE.md).

## Getting help

For questions about YARM, contact
[herbert.van-uffelen@univie.ac.at](mailto:herbert.van-uffelen@univie.ac.at).
When you report a problem, include the details listed in
[Getting help](docs/README.md#getting-help).

## Security

Please don't report security problems in a public issue. Send them by email to
[herbert.van-uffelen@univie.ac.at](mailto:herbert.van-uffelen@univie.ac.at).
This is a temporary contact: YARM doesn't have a dedicated security address
yet, and this section will be updated once one is set up.

## Contributing

Once YARM's public repository is available, you'll be able to report issues
and submit changes there. The details of the contribution process are still
being decided.

## License

YARM is released under the [MIT License](LICENSE).
