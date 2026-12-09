# Troubleshooting

This page lists common YARM problems. For each one, it gives the symptom, the
usual cause, how to check it, and how to fix it.

Commands are written for an installation on a server, run from the
application folder (for example `/var/www/yarm`) as the deploy user. With
Docker, run `php artisan` and `composer` commands through
`docker compose exec php`, as in the [Docker guide](installation/docker.md).

## Where to look first

| What | Where |
| --- | --- |
| Laravel and YARM errors | `storage/logs/laravel.log`, for example `tail -50 storage/logs/laravel.log` |
| Nginx errors | `/var/log/nginx/error.log` (`sudo tail -50 /var/log/nginx/error.log`) |
| PHP-FPM | `sudo systemctl status php8.4-fpm` and `sudo journalctl -u php8.4-fpm` |
| Queue worker | `sudo systemctl status <service>` and `sudo journalctl -u <service>` |
| Docker | `docker compose ps` and `docker compose logs nginx`, `php`, `mysql`, or `queue` |
| Application overview | `php artisan about` |

`php artisan about` shows the environment, the debug mode, the cache state,
and the drivers in use. Before changing anything, make a backup as described
in [Updating YARM](installation/update.md#2-back-up).

## HTTP 500 after a deployment: cache folder missing or not writable

**Symptom.** After an update or deployment, pages fail with "500 Server
Error". `storage/logs/laravel.log` contains:

```text
file_put_contents(...storage/framework/cache/data...): No such file or directory
```

or `Permission denied` for a path below `storage` or `bootstrap/cache`.

**Cause.** Artisan cache commands such as `optimize:clear`, `config:cache`, or
`view:cache` were run as `root`, for example by a deployment script or with
`sudo`. Clearing the cache can remove generated folders, and folders that
`root` creates afterwards belong to `root`. The web server then can't create
or write its cache files. This was observed on 29 September 2026 on
installations that use the ownership approach for file permissions and the
file cache (`CACHE_STORE=file`).

**Check.**

```bash
tail -20 storage/logs/laravel.log
ls -ld storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
ls -la storage/framework/cache/data | head
```

Look for missing folders, or for folders owned by `root` that the web server
can't write to.

**Fix.** Recreate the folders, then restore the permissions with the approach
your installation uses. With the ownership approach:

```bash
APP_USER="${APP_USER:-www-data}"
sudo mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
sudo chown -R "$APP_USER":"$APP_USER" storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

With ACLs, as in the Ubuntu guide, run the `setfacl` commands from
[step 8 of the Ubuntu guide](installation/ubuntu.md#8-set-the-file-permissions)
again. Then reload a page in the browser. A successful cache command doesn't
prove that the web server can write, so always check in the browser.

**Prevent it.** Run Artisan commands as the deploy user, not as `root`. If a
deployment must run as `root`, repair the folders after its last cache
command, as described in [File permissions](INSTALLATION.md#file-permissions).
The ACL approach keeps folders that `root` creates writable for the web
server: in a test on 6 October 2026, the site kept working after cache
commands were run as `root`, also with `CACHE_STORE=file`.

## "500 Server Error" or "Permission denied" in general

**Cause.** The web server can't write to `storage` or `bootstrap/cache`, often
after files were copied, restored, or created by another user.

**Check.** `tail -20 storage/logs/laravel.log` names the path. Compare its
owner and permissions with `ls -ld <path>`.

**Fix.** Restore the permissions from
[File permissions](INSTALLATION.md#file-permissions) or from step 8 of the
[Ubuntu guide](installation/ubuntu.md#8-set-the-file-permissions). With
Docker, check that `UID` and `GID` in `.env` match `id -u` and `id -g`.

## "502 Bad Gateway"

**Cause.** Nginx can't reach PHP-FPM: the service isn't running, or the socket
path in the Nginx configuration is wrong.

**Check.**

```bash
sudo systemctl status php8.4-fpm
grep fastcgi_pass /etc/nginx/sites-enabled/*
ls -l /run/php/
```

**Fix.** Start PHP-FPM with `sudo systemctl start php8.4-fpm`, or correct
`fastcgi_pass` to the socket in `/run/php/` and run
`sudo nginx -t && sudo systemctl reload nginx`. With Docker, check that the
`php` container is running (`docker compose ps`).

## "503 Service Unavailable"

**Cause.** The application is still in maintenance mode, for example after an
update that stopped before `php artisan up`.

**Check.** `php artisan about` shows `Maintenance Mode ... ENABLED`.

**Fix.** Finish the update steps, then run `php artisan up`.

## Database connection errors

**"Access denied for user 'root'@'localhost'".** Laravel uses its default
settings because the `DB_` lines in `.env` are commented out or still contain
the example values. Check with
`grep '^DB_' .env | sed 's/PASSWORD=.*/PASSWORD=(hidden)/'`, correct the
lines, and run `php artisan config:clear`.

**"Access denied for user 'yarm'".** The password in `.env` doesn't match the
database. Correct it and run `php artisan config:clear`. With Docker, MySQL
only reads its passwords when the volume is created for the first time; see
the Docker guide's [Common problems](installation/docker.md#common-problems).

**"Connection refused" or "getaddrinfo ... failed".** The database server
isn't running, or `DB_HOST` is wrong. Check it with
`sudo systemctl status mysql`, or with `docker compose ps` for Docker, where
`DB_HOST` must be `mysql`.

**"attempt to write a readonly database" (SQLite).** The web server needs
write access to both the `database` folder and `database/database.sqlite`; see
step 8 of the [Ubuntu guide](installation/ubuntu.md#8-set-the-file-permissions).

## Changes in `.env` have no effect

**Cause.** Laravel uses a cached configuration (`php artisan config:cache`),
or a queue worker still runs with the old settings.

**Check.** `php artisan about` shows `Config ... CACHED`.

**Fix.**

```bash
php artisan config:clear
php artisan config:cache
php artisan queue:restart
```

With Docker, restart the worker with `docker compose restart queue`.

## Background imports stay "queued"

**Symptom.** The import page keeps showing "The import is queued and waiting
for a background worker."

**Cause.** No queue worker is running, it listens to another queue, or
`QUEUE_CONNECTION` is `sync`.

**Check.**

```bash
grep -E '^(QUEUE_CONNECTION|YARM_BACKGROUND_IMPORTS)=' .env
php artisan queue:failed
```

and check the worker with `sudo systemctl status <service>` or
`docker compose --profile worker ps`. On native Windows, check that the worker
task shows `Running` (replace `yarm-app` with the name of your application
folder):

```powershell
Get-ScheduledTask -TaskName 'YARM queue worker (yarm-app)' | Select-Object TaskName, State
```

**Fix.** Start or restart the worker. If an import fails again with an error
that you have already fixed, the worker still runs the old code; run
`php artisan queue:restart`. The [queue worker guide](../README_QUEUE_WORKER.md#troubleshooting)
has more checks.

## Scheduled tasks don't run

YARM Core only registers scheduled tasks when VIAF or GND lookups are on: the
retries `yarm:retry-viaf`, every minute (see
[VIAF lookups](INSTALLATION.md#viaf-lookups-optional)), and `yarm:retry-gnd`,
every five minutes (see [GND lookups](INSTALLATION.md#gnd-lookups-optional)).
Optional packages or your own application code may add others. To check, run:

```bash
php artisan schedule:list
```

If it lists tasks, Laravel's scheduler must be called every minute. With VIAF
lookups, `php artisan yarm:configure-viaf on` sets this up, and with GND lookups,
`php artisan yarm:configure-gnd on`; in Docker, the
scheduler container does (see [step 10](installation/docker.md#10-enable-viaf-lookups-optional)
of the Docker guide). Otherwise, add this line to the deploy user's crontab
(`crontab -e`):

```text
* * * * * cd /var/www/yarm && php artisan schedule:run >> /dev/null 2>&1
```

Cron itself must run: `systemctl is-active cron` must show `active`.

Native Windows has no cron. There, a Task Scheduler task runs
`schedule:run`; see
[Background imports and the scheduler](installation/windows.md#background-imports-and-the-scheduler).

## Pages look broken after an update

**Symptom.** Missing styles or buttons, or JavaScript errors in the browser
console.

**Cause.** YARM's CSS and JavaScript in `public` are from the previous
release, or the browser shows cached copies.

**Fix.** Run `php artisan yarm:assets`, then reload the page with
**Ctrl+F5**.

## Reference data looks wrong after database maintenance

**Symptom.** After changing statuses, types, languages, or other lookup values
directly in the database, YARM still shows the old values, or a lookup fails.

**Cause.** YARM caches these lookups in Laravel's cache. Changes made directly
in the database don't clear that cache.

**Fix.**

```bash
php artisan optimize:clear
php artisan config:cache
```

Never renumber or recreate reference rows to fix a problem; see
[Reference data](REFERENCE_DATA.md#existing-installations).

## The log file grows very fast

**Cause.** `yarm:install` publishes `app/Providers/YarmHostAppServiceProvider.php`
once; updates don't replace it. In installations set up before YARM `v0.8.13`,
this provider writes every database query with its values to
`storage/logs/laravel.log` when `APP_ENV=local`. These values can include
personal data. Since `v0.8.13`, newly published providers no longer do this,
but existing ones keep it until they are edited.

**Check.** `grep -n 'DB::listen' app/Providers/YarmHostAppServiceProvider.php`
shows whether your provider contains the query logging. After updating to
`v0.8.13` or newer, you can compare your provider with the current template:

```bash
diff vendor/yarm/yarm/src/stubs/YarmHostAppServiceProvider.php.stub app/Providers/YarmHostAppServiceProvider.php
```

**Fix.** Edit the provider by hand: remove the `DB::listen(...)` block and the
`use` lines for `DB` and `Log` if nothing else in the file uses them. Keep the
rest of the provider, such as the language path (`useLangPath`) and the URL
scheme (`URL::forceScheme`), and any changes of your own. Review the result
before you deploy it. See the [v0.8.13 release notes](releases/v0.8.13.md).

On every installation that is not a developer's own machine, also set
`APP_ENV=production` and `APP_DEBUG=false` in `.env`, then run
`php artisan config:clear`. Delete or shorten the old log file afterwards.

## Installation problems

**"Could not find package yarm/yarm".** Check that the package name is
`yarm/yarm`, and that Composer can reach Packagist: `composer diagnose` tests
the connection. If Composer can't use Packagist, install YARM from its Git
repository, as described in
[Installing without Packagist](requirements.md#installing-without-packagist).

**"Could not authenticate against github.com", or "Failed to clone the
git@github.com:HVanUffelen/yarm.git repository".** The Laravel app reads YARM
from its GitHub repository through the GitHub API, which allows only a few
requests without a GitHub login. Earlier versions of the installation guides
added the repository this way. Remove the entry, and Composer uses Packagist
again:

```bash
composer config --unset repositories.yarm
composer update yarm/yarm
```

**Composer reports a missing PHP extension**, for example `ext-gd`. Install the
extension (for PHP 8.4 on Ubuntu, `sudo apt install php8.4-gd`) and run the
Composer command again. All required extensions are listed in
[Requirements](requirements.md).

**The start page shows Laravel's welcome page instead of YARM.** Laravel's
default route is still in `routes/web.php`. Remove it as described in the
installation guides.

**Signing in fails when the email address contains capital letters
(SQLite).** This was a bug in YARM `v0.8.11` and older, fixed in `v0.8.12`.
Update YARM, or type the email address in lower case.

## Platform-specific problems

The installation guides list problems that only occur on their platform:

- [Ubuntu](installation/ubuntu.md#common-problems)
- [Windows](installation/windows.md#common-problems)
- [Docker](installation/docker.md#common-problems)
