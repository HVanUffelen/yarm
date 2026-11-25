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
   for changed settings, new requirements, and migrations. Some releases
   change files that `yarm:install` published into your application only once,
   such as `app/Providers/YarmHostAppServiceProvider.php` or the JavaScript
   sources in `resources/js`. An update doesn't replace those files; the
   release notes in [`docs/releases`](../releases/) say when they need a
   manual, reviewed edit, and for JavaScript sources also a frontend rebuild,
   as for [`v0.8.13`](../releases/v0.8.13.md).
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
5. **Make a backup** ([step 2](#2-back-up)). Don't skip this step: it is what
   makes a rollback possible.

Run all commands as the deploy user, from the application folder, without
`sudo`, except where `sudo` is shown. The commands below are for an Ubuntu
installation; [Docker and Windows](#docker-and-windows) follow below.

Run `sudo -v` once before you paste a block of commands. It asks for your
password and lets the following `sudo` commands run without asking again for
a few minutes. Otherwise `sudo` can ask for the password in the middle of a
pasted block, and the lines after it can be read as the password.

## 1. Stop the application

Put YARM into maintenance mode, so nobody changes data during the backup and
the update, and stop the queue worker if you run one as a systemd service (use
your service name):

```bash
cd /var/www/yarm
sudo -v
php artisan down
sudo systemctl stop yarm-catalog-a-queue
```

Visitors now see a "Service Unavailable" page. In this guide the worker
service is called `yarm-catalog-a-queue`, as in the
[queue worker guide](../../README_QUEUE_WORKER.md); skip the `systemctl` lines
if you don't run a worker service.

## 2. Back up

Back up the whole application folder without `vendor`, and with MySQL also the
database:

```bash
mkdir -p ~/yarm-backups
tar -czf ~/yarm-backups/yarm-app-before-update.tar.gz --exclude=./vendor -C /var/www/yarm .
sudo mysqldump --single-transaction yarm > ~/yarm-backups/yarm-db-before-update.sql
ls -lh ~/yarm-backups
```

The archive contains everything needed to go back: `composer.json` and
`composer.lock` (the previous versions), the published YARM files, `.env`, the
uploaded files in `storage/app`, and, with SQLite, the database
`database/database.sqlite`. `vendor` is left out because `composer install`
recreates it from `composer.lock`.

Keep the backup until you are sure the update works. It contains passwords and
personal data, so store it privately.

## 3. Update

```bash
composer update yarm/yarm
php artisan yarm:install
php artisan yarm:assets
php artisan migrate --force
```

| Command | Purpose |
| --- | --- |
| `composer update yarm/yarm` | Installs the newest YARM release that your `composer.json` allows |
| `php artisan yarm:install` | Adds files that are new in this release. Existing files are skipped, so your settings stay |
| `php artisan yarm:assets` | Replaces YARM's CSS, JavaScript, fonts, and images with the new versions |
| `php artisan migrate --force` | Applies database changes of the new release. "Nothing to migrate" is normal when there are none |

`yarm:install` may report that it updated `App\Models\User`, even when nothing
changed in the model. That is expected. Don't run `yarm:install --force`
during an update: it overwrites files you may have changed (see
[Published files](../UPGRADING.md#published-files)).

**VIAF lookups (from v0.8.33).** An update keeps your VIAF choice and doesn't
ask. Installations without a VIAF setting in `.env` count as on, as before. If
VIAF is on and no scheduler runs for the application, `yarm:install` reports
`Scheduler: not_configured` and prints a cron line, but doesn't add it.
Retries of VIAF lookups then don't run. Either set up the scheduler with
`php artisan yarm:configure-viaf on`, or switch VIAF off with
`php artisan yarm:configure-viaf off`. See
[VIAF lookups](../INSTALLATION.md#viaf-lookups-optional); for Docker, see
[step 10](docker.md#10-enable-viaf-lookups-optional) of the Docker guide.

**GND lookups (from v0.8.61).** An update keeps them off unless you switched
them on, and adds no database columns. If `yarm/lod` or `yarm/adminnames` is
installed, update it together with YARM: Composer refuses versions older than
0.4.6 and 0.3.8. Updating changes no people that were imported before. See
[GND lookups](../INSTALLATION.md#gnd-lookups-optional).

**Role "Author/Editor (all records)" (from v0.8.67).** New installations let
this role see files for editors. An update doesn't change existing roles. If
users with this role don't see files under **Only (visible) for yarm-editors**,
back up the database and run this SQL statement:

```sql
UPDATE roles4users
SET permissions = REPLACE(permissions, 'show-yarm--files', 'show-yarm-files')
WHERE slug = 'author_all';
```

**Links that change groups (from v0.8.67).** Adding records to a group or
removing them only works with the button in the result list. Saved addresses
or scripts that do it with a GET request get HTTP 405.

**Catalog Import (from v0.8.68).** If `yarm/catalog-import` is installed,
update both packages together:

```bash
composer update yarm/yarm yarm/catalog-import
```

Composer refuses `v0.8.68` with a Catalog Import version older than 0.8.7.

If you deploy a `composer.lock` that you already tested in a copy, use
`composer install --no-dev --optimize-autoloader` instead of
`composer update yarm/yarm`, as described in
[Upgrading](../UPGRADING.md#deploy-the-tested-lock-file).

## 4. Start the application again

Rebuild the caches, then start the worker and end maintenance mode:

```bash
php artisan optimize:clear
php artisan config:cache
php artisan view:cache
sudo systemctl start yarm-catalog-a-queue
php artisan up
```

## 5. Check the result

```bash
composer show yarm/yarm | grep versions
curl -s -o /dev/null -w 'login page: %{http_code}\n' http://localhost/login
```

The version must be the new one, and the login page must return `200`. Then
sign in, open **Search**, and check a few records. If you use background
imports, start a small test import.

## Docker and Windows

**Docker:** run the steps from the project folder, and the Artisan and
Composer commands through the `php` container:

```bash
# 1. Stop
docker compose stop queue
docker compose exec php php artisan down

# 2. Back up
docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -u root --single-transaction yarm' > yarm-db-before-update.sql
tar -czf yarm-app-before-update.tar.gz --exclude=./vendor -C app .

# 3. Update
docker compose exec php composer update yarm/yarm
docker compose exec php php artisan yarm:install
docker compose exec php php artisan yarm:assets
docker compose exec php php artisan migrate --force

# 4. Start again
docker compose exec php php artisan optimize:clear
docker compose exec php php artisan config:cache
docker compose exec php php artisan view:cache
docker compose --profile worker up -d
docker compose exec php php artisan up
```

If you use the scheduler container for VIAF lookups, add `--profile scheduler`
to the `up -d` command, and stop it with `docker compose stop scheduler` in
step 1.

Move the two backup files out of the project folder afterwards and keep them
private.

**Windows (WSL2):** run the Ubuntu commands in the Ubuntu terminal, in the
application folder (for example `~/yarm-app`), without the `systemctl` and
`mysqldump` lines (the Windows guide uses SQLite and no worker service). Stop
`php artisan serve` with **Ctrl+C** before step 1 and start it again after
step 4.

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

Then run the rest of [step 3](#3-update) and [step 4](#4-start-the-application-again). See
[Optional packages](../UPGRADING.md#optional-packages).

From v0.8.33, Core can't be installed together with `yarm/lod` older than
0.3.27. If `yarm/lod` is installed, update it in the same command.

## Roll back

If the new version doesn't work, go back to the state from before the update
with the backup from [step 2](#2-back-up).

**A rollback replaces the current data.** The files and the database are reset
to the moment of the backup; changes made after it are lost.

Keep the website and the worker stopped until everything is restored: the
previous code, the published files, the configuration, the uploaded files, and
the database. Only then rebuild the caches and start again. On an Ubuntu
installation:

```bash
cd /var/www/yarm
sudo -v

# Stop (if the site or the worker is running again)
php artisan down
sudo systemctl stop yarm-catalog-a-queue

# Restore the files: composer.json and composer.lock, published files, .env,
# uploaded files, and with SQLite the database
tar -xzf ~/yarm-backups/yarm-app-before-update.tar.gz -C /var/www/yarm

# Install the previous versions from the restored composer.lock
composer install

# With MySQL: recreate the database empty, then restore the backup into it
sudo mysql -e "DROP DATABASE yarm; CREATE DATABASE yarm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
sudo mysql yarm < ~/yarm-backups/yarm-db-before-update.sql

# Find migration files that the update added (see below)
tar -tzf ~/yarm-backups/yarm-app-before-update.tar.gz | grep '^\./database/migrations/.*\.php$' | sed 's#^\./##' | sort > ~/yarm-backups/migrations-before-update.txt
ls database/migrations/*.php | sort > ~/yarm-backups/migrations-now.txt
comm -13 ~/yarm-backups/migrations-before-update.txt ~/yarm-backups/migrations-now.txt
php artisan migrate:status | grep -i pending

# STOP HERE if `comm` listed files: review them and delete only the confirmed
# ones, as described below the commands. Then continue.

# Only now: rebuild caches and start again
php artisan optimize:clear
php artisan config:cache
php artisan view:cache
sudo systemctl start yarm-catalog-a-queue
php artisan up
```

The archive was made in maintenance mode, so the application stays in
maintenance mode after unpacking it until `php artisan up`.

The database is recreated before the import because the dump only contains
the tables that existed at the time of the backup. Tables that the newer
release created would otherwise stay in the database. The dump contains all
tables of the `yarm` database, including your application's own, and the
`yarm` user's permissions on the database are kept.

The command uses the database name and character set from the
[Ubuntu guide](ubuntu.md#option-b-mysql-84). If your installation uses another
name or character set, check them before you drop the database, and use them
in the `CREATE DATABASE` command:

```bash
sudo mysql -e "SHOW CREATE DATABASE yarm;"
```

Unpacking the archive replaces files that existed at the time of the backup.
Files uploaded after the backup stay in `storage/app`, but the restored
database no longer refers to them. If the new version has already been in use
for a while, decide whether losing the data entered since the backup is
acceptable before you roll back.

Unpacking the archive doesn't delete files that the update added. The `comm`
command lists migration files that exist now but were not in the backup, so
they were added after it. `migrate:status` lists all migrations that have not
run on the restored database.

Don't assume that every pending migration came with the update: your
application can have pending migrations of its own. Delete a migration file
from `database/migrations` only if it appears in the `comm` output, is
**Pending**, and you have confirmed that the update added it, for example by
reading the file or by finding it in the newer release's
`src/database/migrations` folder in the YARM repository. Keep all other
migration files. Deleting the update's files prevents a later `migrate` from
applying them to the restored database by mistake.

With Docker, use the same order:

```bash
docker compose stop nginx queue
docker compose exec php php artisan down
tar -xzf yarm-app-before-update.tar.gz -C app
docker compose exec php composer install
docker compose exec mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -u root -e "DROP DATABASE yarm; CREATE DATABASE yarm;"'
docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -u root yarm' < yarm-db-before-update.sql
tar -tzf yarm-app-before-update.tar.gz | grep '^\./database/migrations/.*\.php$' | sed 's#^\./##' | sort > migrations-before-update.txt
(cd app && ls database/migrations/*.php) | sort > migrations-now.txt
comm -13 migrations-before-update.txt migrations-now.txt
docker compose exec php php artisan migrate:status | grep -i pending
# STOP HERE if `comm` listed files: review them and delete only the confirmed
# ones from app/database/migrations, as described above. Then continue.
docker compose exec php php artisan optimize:clear
docker compose exec php php artisan config:cache
docker compose exec php php artisan view:cache
docker compose --profile worker up -d
docker compose exec php php artisan up
```

Check the result as in [step 5](#5-check-the-result).

**Limitation:** no YARM release with migrations has been rolled back yet. The
rollback was tested with a simulated release migration that created a new
table (see [Tested setup](#tested-setup)), not with a real release whose
migrations change existing tables or data. After a release whose migrations
changed the database, restoring the database backup is essential, and the
previous code may not work with a database that was not restored.

## Tested setup

All tests ran on 6 October 2026.

**Update on Ubuntu with MySQL.** On the server from the
[Ubuntu guide](ubuntu.md) (Ubuntu 24.04.4 LTS, PHP 8.4.26, Nginx, MySQL
8.4.11, ACL permissions), YARM was updated from `v0.8.11` to `v0.8.12` with the
commands of steps 3–5. `migrate` reported "Nothing to migrate", the login page
returned `200`, and the existing record was still there. This test used an
earlier version of this guide, which backed up only `.env`, the Composer files,
and `storage/app`, and ran `php artisan down` after the backup.

**Update and rollback in the current order.** Steps 1–5 and the rollback were
then run as written on two installations. Because no newer release than
`v0.8.12` existed, the "update" switched to `v0.8.11` with
`composer require yarm/yarm:0.8.11`, and the rollback returned to `v0.8.12`. A
reference was created after the update to check that the rollback restored the
data:

- **Ubuntu with SQLite** (same server, no worker service): the backup archive
  was 3.8 MB. After the rollback, `composer install` returned to `v0.8.12`,
  `composer.json` had its previous constraint again, no migration was pending,
  the comparison with the backup listed no added migration files (35 before
  and after; a file added for the test was listed correctly),
  the reference created after the update was gone, and the login page
  returned `200`.
- **Docker with MySQL** (the setup from the [Docker guide](docker.md) on
  Windows 11 with Docker Desktop): the same results, with the database
  restored from the dump and the worker container stopped until the end.
- **Recreating the MySQL database before the import** was tested separately
  on 7 October 2026 on the Docker setup: a table created after the backup was
  gone after the restore, all records were back, and the application, which
  connects as the `yarm` user, worked again.

**Rollback with a migration and a worker service.** On 7 October 2026, the
Ubuntu server was switched to MySQL 8.4.11, and a worker service was set up as
in the [queue worker guide](../../README_QUEUE_WORKER.md#production-setup)
(`yarm-catalog-a-queue`, running as `www-data`); a background import through
the service worked. Steps 1–5 were then run as written, with `systemctl` and
`mysqldump`. To simulate a release with a migration, step 3 switched to
`v0.8.11` and added a migration that created the table `release_test_table`,
and a reference was created after the update. The rollback was run as written:

- the worker service was stopped until the end and was `active` again
  afterwards;
- the database was recreated and restored: `release_test_table` and the
  reference created after the update were gone, and the earlier records were
  back;
- the comparison with the backup listed exactly the added migration file,
  which `migrate:status` also showed as **Pending**; after deleting it, no
  migration was pending;
- `composer install` returned to `v0.8.12`, and the login page returned `200`.

During this test, `sudo` asked for the password in the middle of a pasted
block, which is why the guide recommends `sudo -v` first.

**Commands run as `root`.** On the Ubuntu server with MySQL, `optimize:clear`,
`config:cache`, and `view:cache` were run with `sudo`, also with
`CACHE_STORE=file` and a cache entry written by `root`. Thanks to the ACL
permissions, the folders `root` created stayed writable for the web server,
and the site kept working.

**Update to v0.8.34 (VIAF lookups).** On 28 October 2026, a new installation
from the [Docker guide](docker.md) was set back to `v0.8.31` with the
constraint `^0.8`, without VIAF settings in `.env` and with a cached
configuration (`config:cache`). `php artisan down` and steps 3 and 4 of the
Docker commands above were then run as written. `composer update yarm/yarm`
installed `v0.8.34`, every command succeeded, and the login page returned
`200`. VIAF stayed on, as before the
update, and `yarm:install` reported `Scheduler: not_configured` with the cron
line, without adding anything.

Not tested: a rollback after a real YARM release whose migrations change
existing tables or data, the Windows variant, and updates with optional
packages.
