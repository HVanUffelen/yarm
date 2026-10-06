# Updating YARM

This guide updates an existing YARM installation to a newer release, and
explains how to go back if the update fails. It uses the setups from the
[Ubuntu](ubuntu.md), [Windows](windows.md), and [Docker](docker.md) guides.

For the general deployment rules behind these steps, such as testing in a
staging copy and deploying a tested `composer.lock`, see
[Upgrading](../UPGRADING.md).

## Before you update

1. **Read the release notes.** Check the
   [changelog](../../CHANGELOG.md) and the
   [latest release](https://gitlab.phaidra.org/dlbt/yarmvl12/-/releases/permalink/latest)
   for changed settings, new requirements, and migrations.
2. **Note the current version**, so you know what to go back to:

   ```bash
   composer show yarm/yarm | grep versions
   ```

3. **Check optional packages.** If you also use optional YARM packages and a
   new package release needs a newer Core, update Core first, or update Core
   and the packages together in one Composer command (see
   [Updating with optional packages](#updating-with-optional-packages)).
4. **Test the update in a copy first** if the installation is used by other
   people. A copy of the server with a copy of the database is enough.
5. **Make a backup** (next section). Don't skip this step: it is what makes a
   rollback possible.

## 1. Back up

Back up the database, `.env`, the Composer files, and the uploaded files from
the same moment. On an Ubuntu installation with MySQL:

```bash
cd /var/www/yarm
mkdir -p ~/yarm-backups
sudo mysqldump --single-transaction yarm > ~/yarm-backups/yarm-db-before-update.sql
tar -czf ~/yarm-backups/yarm-files-before-update.tar.gz .env composer.json composer.lock storage/app
ls -lh ~/yarm-backups
```

With SQLite, the database is the file `database/database.sqlite`. Add it to
the `tar` command instead of running `mysqldump`.

For Docker, use the commands in the Docker guide's
[Backups](docker.md#backups) section, and also copy `app/composer.json` and
`app/composer.lock`.

Keep the backup until you are sure the update works. It contains passwords and
personal data, so store it privately.

## 2. Update

Run all commands as the deploy user, from the application folder, without
`sudo`. On an Ubuntu installation:

```bash
cd /var/www/yarm
php artisan down

composer update yarm/yarm
php artisan yarm:install
php artisan yarm:assets
php artisan migrate --force

php artisan optimize:clear
php artisan config:cache
php artisan view:cache
php artisan queue:restart
php artisan up
```

What the commands do:

| Command | Purpose |
| --- | --- |
| `php artisan down` | Maintenance mode: visitors see a "Service Unavailable" page, so nobody changes data during the update |
| `composer update yarm/yarm` | Installs the newest YARM release that your `composer.json` allows |
| `php artisan yarm:install` | Adds files that are new in this release. Existing files are skipped, so your settings stay |
| `php artisan yarm:assets` | Replaces YARM's CSS, JavaScript, fonts, and images with the new versions |
| `php artisan migrate --force` | Applies database changes of the new release. "Nothing to migrate" is normal when there are none |
| `optimize:clear`, `config:cache`, `view:cache` | Removes old caches and builds new ones |
| `php artisan queue:restart` | Tells running queue workers to restart with the new code |
| `php artisan up` | Ends maintenance mode |

`yarm:install` may report that it updated `App\Models\User`, even when nothing
changed in the model. That is expected. Don't run `yarm:install --force`
during an update: it overwrites files you may have changed (see
[Published files](../UPGRADING.md#published-files)).

If you deploy a `composer.lock` that you already tested in a copy, use
`composer install --no-dev --optimize-autoloader` instead of
`composer update yarm/yarm`, as described in
[Upgrading](../UPGRADING.md#deploy-the-tested-lock-file).

**Docker:** run the same commands through the `php` container, for example
`docker compose exec php php artisan down` and
`docker compose exec php composer update yarm/yarm`. Instead of
`queue:restart`, restart the worker container with
`docker compose restart queue`.

**Windows (WSL2):** run the same commands in the Ubuntu terminal, in the
application folder (for example `~/yarm-app`). Stop `php artisan serve` with
**Ctrl+C** before the update and start it again afterwards.

## 3. Check the result

```bash
composer show yarm/yarm | grep versions
curl -s -o /dev/null -w 'login page: %{http_code}\n' http://localhost/login
```

The version must be the new one, and the login page must return `200`. Then
sign in, open **Search**, and check a few records. If you use background
imports, start a small test import.

## Run commands as the right user

Run Artisan and Composer as the deploy user, not as `root` or with `sudo`.
Files that `root` creates can belong to `root`, and the web server may then be
unable to write to them.

The Ubuntu guide's
[ACL permissions](ubuntu.md#8-set-the-file-permissions) keep files writable
for both the deploy user and the web server, even when a command was run as
`root` by mistake. If your installation uses the ownership approach instead,
and cache commands were run as `root`, recreate the writable folders and
restore their ownership afterwards, as described in
[File permissions](../INSTALLATION.md#file-permissions). Otherwise the site can
fail with HTTP 500 and this error in `storage/logs/laravel.log`:

```text
file_put_contents(...storage/framework/cache/data...): No such file or directory
```

See [Troubleshooting](../troubleshooting.md#http-500-after-a-deployment-cache-folder-missing-or-not-writable)
for the diagnosis and fix.

## Reference data during updates

YARM's lookup tables (statuses, types, roles, languages, and others) are
installation-specific: their numeric IDs differ between installations. An
update must keep them as they are:

- Don't renumber, remap, delete, or recreate existing rows to make them match
  another installation or the seed files.
- Don't run the seeders to "reset" reference data. They only add missing rows
  and are not a cleanup tool.
- Settings in `.env` and `config/yarm.php` must use names, codes, or slugs,
  such as `eng`, `PDF`, or `All rights reserved`, not numeric IDs. Core still
  accepts numeric values for now, only for compatibility with older
  configurations. The four installations maintained by the YARM team have
  already been converted and audited (see
  [Release verification](../RELEASE_VERIFICATION.md#2026-09-29-semantic-reference-data-rollout)).

If you change reference data directly in the database, clear the application
caches afterwards, because YARM caches these lookups:

```bash
php artisan optimize:clear
php artisan config:cache
```

Details are in [Reference data](../REFERENCE_DATA.md#existing-installations).

## Updating with optional packages

When an optional YARM package needs a newer Core, for example because it uses
a newer reference-data API, Core must be updated first or in the same Composer
command. Update them together:

```bash
composer update yarm/yarm yarm/<package> --with-all-dependencies
```

Then run the rest of [step 2](#2-update) and restart the queue workers. See
[Optional packages](../UPGRADING.md#optional-packages).

## Roll back

If the new version doesn't work, go back to the version from before the
update with the backup from [step 1](#1-back-up). On an Ubuntu installation
with MySQL:

```bash
cd /var/www/yarm
php artisan down

tar -xzf ~/yarm-backups/yarm-files-before-update.tar.gz composer.json composer.lock
composer install
php artisan yarm:assets

sudo mysql yarm < ~/yarm-backups/yarm-db-before-update.sql

php artisan optimize:clear
php artisan config:cache
php artisan view:cache
php artisan queue:restart
php artisan up
```

- The old `composer.json` and `composer.lock` make `composer install` go back
  to exactly the previous versions.
- Restoring the database is needed when the update ran migrations. It
  **replaces the current database**: changes made after the backup are lost.
- If the update also changed `.env` or uploaded files, restore them from the
  same archive with `tar -xzf ~/yarm-backups/yarm-files-before-update.tar.gz -C /var/www/yarm`.

For Docker, follow the Docker guide's [Restore](docker.md#restore) steps, then
run `composer install` and `php artisan yarm:assets` through the `php`
container.

Check the result as in [step 3](#3-check-the-result).

## Tested setup

On 6 October 2026, these steps were tested on the server from the
[Ubuntu guide](ubuntu.md) (Ubuntu 24.04.4 LTS, PHP 8.4.26, Nginx, MySQL
8.4.11, ACL permissions):

- **Update** from YARM `v0.8.11` to `v0.8.12` with the commands in steps 1–3.
  The backup was about 500 KB, `migrate` reported "Nothing to migrate", the
  login page returned `200`, and the existing record was still there.
- **Roll back** to `v0.8.11` with the commands above, including the database
  restore. Composer reported "Downgrading yarm/yarm (v0.8.12 => v0.8.11)", and
  the site worked. The update to `v0.8.12` was then run again successfully.
- **Commands run as `root`:** `optimize:clear`, `config:cache`, and
  `view:cache` were run with `sudo`, also with `CACHE_STORE=file` and a cache
  entry written by `root`. Thanks to the ACL permissions, the folders `root`
  created stayed writable for the web server, and the site kept working.

Not tested: the Docker and Windows variants of the update, updates with
optional packages, and rollbacks after a release with migrations.
