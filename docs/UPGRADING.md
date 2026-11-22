# Upgrading YARM

Treat a YARM upgrade as an application deployment because it can include PHP code, migrations, published assets, configuration changes, and queue job changes.

For step-by-step commands, including backup and rollback, see
[Updating YARM](installation/update.md).

## Prepare the upgrade

1. Read the release notes and compare any changed configuration or environment examples.
2. Back up the database and uploads.
3. Perform the upgrade in a development or staging copy first.
4. Check for local edits in published files and in the host integration files created by `yarm:install`.

Update dependencies in the development environment:

```bash
composer update yarm/yarm --with-all-dependencies
```

Run migrations and the application's tests, then exercise sign-in, search, record editing, import/export, file access, and installed add-ons. Commit the resulting `composer.lock` with the application change.

## Deploy the tested lock file

On the server, install exactly the versions in `composer.lock`:

```bash
composer install --no-dev --optimize-autoloader
php artisan yarm:install
php artisan yarm:assets
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan view:cache
php artisan queue:restart
```

`composer install` preserves the tested dependency versions. Running an unconstrained `composer update` directly on production can install versions that were never tested together.

If deployment commands run as `root`, finish by recreating Laravel's writable
directories and restoring their permissions with the approach the installation
uses (see [File permissions](INSTALLATION.md#file-permissions)). With the
ownership approach, return them to the web-server user:

```bash
APP_USER="${APP_USER:-www-data}"

mkdir -p storage/framework/cache/data
mkdir -p storage/framework/sessions
mkdir -p storage/framework/views
mkdir -p bootstrap/cache

chown -R "$APP_USER":"$APP_USER" storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
```

With the ACL approach from the
[Ubuntu guide](installation/ubuntu.md#8-set-the-file-permissions), run its
`setfacl` commands again instead.

Do this after the final cache command. A missing or unwritable
`storage/framework/cache/data` directory causes file-cache writes to return a
500 response even when migrations and configuration caching succeeded. The log
then shows:

```text
file_put_contents(...storage/framework/cache/data...): No such file or directory
```

The diagnosis and recovery are described in
[Troubleshooting](troubleshooting.md#http-500-after-a-deployment-cache-folder-missing-or-not-writable).

## Published files

Run `php artisan yarm:install` without `--force` to add newly introduced core
and extension configuration while preserving existing deployment settings.
Run `php artisan yarm:assets` to force-refresh core and installed extension
assets. Extension packages register their own asset tags, so adding a package
does not require a deployment-script change.

Do not run `php artisan yarm:install --force` automatically during every deployment. It overwrites published YARM files and can replace application customizations.

When a release changes published files, compare the package source with the application's published copy. Apply the required changes deliberately. If you choose to republish with `--force`, first save or commit local changes and review the resulting diff:

```bash
php artisan yarm:install --force
```

## Optional packages

Upgrade optional YARM packages in the same staging cycle. Their Composer constraints, migrations, assets, commands, and configuration can affect the core application. Restart long-running queue workers after all package code has been deployed.

When an optional package adopts a new Core API, publish and make the required
Core release available before deploying the dependent package releases. Update
Core and those packages as one coordinated Composer operation. Each dependent
package must declare the minimum compatible `yarm/yarm` constraint so Composer
cannot install it with an older Core. Test the complete resolved set before
production deployment.

## Rollback planning

Keep the previous release and its `composer.lock` available. A code rollback may not be enough after a migration has changed data or schema, so determine the database rollback or restore procedure before deployment. Restore database and uploads from a consistent backup when a full rollback is required.
