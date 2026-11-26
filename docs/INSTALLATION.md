# Installing YARM

## Requirements

- PHP 8.4 or newer
- Laravel 12
- SQLite or MySQL 8.4
- Composer
- PHP extensions: cURL, DOM, GD, Intl, LibXML, SimpleXML, XSL, and ZIP
- A web server supported by Laravel

YARM core supports SQLite and MySQL 8.4. SQLite is the simplest option for evaluation, personal installations, and smaller deployments. MySQL is recommended for larger multi-user production installations. Optional packages can have additional database requirements; read each installed package's documentation before enabling it.

## 1. Prepare the Laravel application

Create or open a Laravel 12 application. Configure at least the application URL, database, mail delivery, and filesystem in its root `.env`.

For SQLite, create the database file if Laravel has not already created it:

```bash
touch database/database.sqlite
```

Configure the host `.env`:

```dotenv
APP_URL=https://yarm.example.org

DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/application/database/database.sqlite

FILESYSTEM_DISK=local
```

For MySQL:

```dotenv
APP_URL=https://yarm.example.org

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=yarm
DB_USERNAME=yarm
DB_PASSWORD=change-this

FILESYSTEM_DISK=local
```

Create the MySQL database separately and use a dedicated database user with access only to that database. Configure HTTPS and Laravel's production settings before exposing the application publicly.

Before continuing, confirm that Laravel resolves the intended default
connection:

```bash
php artisan config:clear
php artisan config:show database
```

The output's `default` value must be either `sqlite` or `mysql`, matching the
database you prepared.

## 2. Install and publish YARM

```bash
composer require yarm/yarm
php artisan yarm:install
```

The installer publishes configuration, migrations, seeders, views, translations, compiled public assets, storage files, and host integration files. It also publishes configuration registered by installed optional packages. Existing published files are preserved unless `--force` is explicitly supplied. It registers `App\Providers\YarmHostAppServiceProvider`, adds the required YARM and Sanctum traits to the host `User` model, and checks the Laravel base controller and API route registration.

Read the installer output. If it cannot safely update a host file, it prints the manual change that is required.

On a new installation, the installer asks whether to enable VIAF lookups: "Enable optional VIAF authority lookups and automatic retries? (yes/no) [no]". The default is No. Choose Yes only if cron runs on the server, or if you run Laravel's scheduler another way. See [VIAF lookups](#viaf-lookups-optional) before you choose; you can change the choice later.

YARM supplies the application root route. Remove or fully comment out Laravel's default `Route::get('/', ...)` block in `routes/web.php` to avoid a route conflict.

## 3. Configure YARM

YARM reads configuration from the host application's root `.env`. Copy only the settings you want to override from [`src/stubs/yarm.env.example`](../src/stubs/yarm.env.example). Do not create a `.env` inside `vendor/yarm/yarm`.

For example:

```dotenv
YARM_SYS_TITLE="Research Bibliography"
YARM_SYS_ORGANISATION="Example University"
YARM_SYS_ADMINISTRATOR=bibliography@example.org
YARM_UPLOAD_FILES=true
YARM_GROUPS=true
YARM_PARENTS_CHILDREN=true
```

See [Configuration](CONFIGURATION.md) for all core settings.

## 4. Create the schema and reference data

Run these commands only after the host application's default database
connection points to the prepared SQLite or MySQL database. The optional
`YARM_DB_CONNECTION` setting does not redirect Laravel's schema migrations.

```bash
php artisan migrate
php artisan db:seed --class='Database\Seeders\YarmDatabaseSeeder'
```

The YARM seeder loads roles and the controlled values needed by the application. It is additive and preserves existing rows and IDs when the same stable name, code, or slug already exists. It does not replace the host application's `DatabaseSeeder` and does not create a default user. See [Reference data](REFERENCE_DATA.md) for the required semantic rows and the tables that may start empty.

## 5. Create the first administrator

```bash
php artisan yarm:create-admin
```

The command prompts for a name, email address, and hidden password. The password must have at least 12 characters and include uppercase and lowercase letters, a number, and a symbol.

For unattended deployment, pass the name of a protected environment variable rather than putting the password in command history:

```bash
export YARM_ADMIN_PASSWORD='temporary-secret-value'
php artisan yarm:create-admin \
    --name='YARM Administrator' \
    --email='admin@example.org' \
    --password-env=YARM_ADMIN_PASSWORD
unset YARM_ADMIN_PASSWORD
```

## 6. Verify the installation

```bash
php artisan about
php artisan route:list --path=yarm
php artisan route:list --path=api
```

Open `APP_URL`, sign in with the administrator account, create a test reference, search for it, and verify that any configured upload disk accepts a small test file.

## Frontend assets

`yarm:install` publishes compiled assets during initial installation. After a
Composer update, refresh core and all installed extensions' force-safe assets
with:

```bash
php artisan yarm:assets
```

Each extension registers its own assets, so this command also covers packages
installed after the deployment script was written. Configuration and other
deployment-owned files are excluded from this forced refresh.

A production installation does not need Node.js merely to serve those assets. To change and rebuild frontend assets in a development checkout, install the JavaScript dependencies and run the project build:

```bash
npm install
npm run dev
```

## File permissions

The web-server user must be able to write to Laravel's `storage` and `bootstrap/cache` directories and to the configured upload disk. Use normal Laravel ownership and permissions for the deployment platform; do not make these directories world-writable.

Choose one of two approaches:

- **Runtime files belong to the application user.** The web-server user, for
  example `www-data`, owns `storage` and `bootstrap/cache`. The ownership
  commands below are an example of this approach.
- **Separate deploy user and `www-data`.** The deploy user owns the
  application files, and access control lists (ACLs) give both users write
  access, including to files created later. For this setup, follow the ACL
  instructions in
  [step 8 of the Ubuntu guide](installation/ubuntu.md#8-set-the-file-permissions)
  instead of the ownership commands below.

Run cache-building commands as the application user where possible. When a
deployment runs Artisan as `root`, perform the final directory creation and
permission repair, using the ownership commands or the ACL commands depending
on your approach, after the last `optimize:clear`, `config:cache`, or
`view:cache` command. Cache cleanup can remove generated subdirectories; if the
web process cannot recreate them, the next request fails with HTTP 500 and a
`file_put_contents(...storage/framework/cache/data...): No such file or
directory` error. [Troubleshooting](troubleshooting.md#http-500-after-a-deployment-cache-folder-missing-or-not-writable)
describes the diagnosis and recovery.

Example for deployments where runtime files belong to the application user
(`www-data` on a typical Ubuntu server):

```bash
APP_USER="${APP_USER:-www-data}"

mkdir -p storage/framework/cache/data
mkdir -p storage/framework/sessions
mkdir -p storage/framework/views
mkdir -p bootstrap/cache

chown -R "$APP_USER":"$APP_USER" storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
```

If uploaded files must be served through Laravel's public storage link, create it with:

```bash
php artisan storage:link
```

Whether that link is needed depends on the selected filesystem disk and web-server setup.

## Background imports

Small imports can run in the request. Background imports are off until you switch them on, and they need a queue connection and a continuously running worker. Set `QUEUE_CONNECTION=database` and `YARM_BACKGROUND_IMPORTS=true` in `.env`, run the migrations, and follow the [queue worker guide](../README_QUEUE_WORKER.md). On native Windows, see [Background imports and the scheduler](installation/windows.md#background-imports-and-the-scheduler).

## VIAF lookups (optional)

YARM can look up authority data for people in VIAF, such as VIAF, GND, or ISNI identifiers. New installations have it switched off unless you enable it.

When VIAF lookups are **on**:

- the reference form shows the pencil next to each person, which opens the name-details editor, and users get the "New name modal" setting. Lookups in this editor need a role that may add or change records and are limited to 20 per minute for each user;
- imports can look up authority identifiers for contributors, depending on the import source;
- YARM counts every request it sends to VIAF, including failed ones, against one budget: at most 800 per day (UTC) and 9,000 in any 30 days. When VIAF answers with HTTP 429 or asks YARM to wait, YARM waits as long as VIAF says. Requests sent outside YARM, for example with `curl`, are not counted;
- when YARM defers a lookup, imports still finish. YARM defers a lookup when the budget is used up, when VIAF answers with HTTP 429 or 403, while YARM waits after such an answer or after VIAF reported that it is close to its own limit, or when the budget file can't be read or written. Deferred lookups are kept and retried later by `php artisan yarm:retry-viaf`, which Laravel's scheduler runs every minute. Other failures, such as a timeout or a connection error, don't always create a retry. Retries only fill in missing identifiers; they don't overwrite existing values or reviewed fields.

The budget belongs to YARM Core and works without optional packages. Core's name lookups, imports, and optional packages that look up VIAF through Core or the `yarm/lod` package all count against it.

When VIAF lookups are **off**, YARM sends no requests to VIAF, schedules no retries, and doesn't need cron. The pencil and the "New name modal" setting are hidden.

### Choose during installation

| Command | Result |
| --- | --- |
| `php artisan yarm:install` in a terminal | Asks; the default is No |
| `php artisan yarm:install` in a script, without a terminal | Off |
| `php artisan yarm:install --viaf=on` | On |
| `php artisan yarm:install --viaf=off` | Off |

The choice is saved as `YARM_VIAF_ENABLED` in `.env`. The previous `.env` is backed up first, in `storage/app/yarm/config-backups`.

### What enabling does

1. It creates the folder `storage/app/yarm/viaf`, where the budget is recorded, and checks that the user running the command can create and replace files in it. Run the command as the user that runs PHP or as your deploy user, not with `sudo`: as `root`, it stops and asks for `--app-user=www-data` (or your PHP user).
2. It makes sure Laravel's scheduler runs every minute. If an entry with `schedule:run` for this application already exists, in `/etc/crontab`, `/etc/cron.d`, or the user's crontab, it is reused. Otherwise, one line is added to the crontab of the user running the command, after a backup of that crontab. Other entries stay as they are.

Cron must already be installed and running; YARM doesn't install or start it. Without cron, the command stops with "No crontab command is available" (on Windows: "Windows has no cron") and doesn't change the setting.

In containers and on systems without cron, use `--scheduler=external`. YARM then doesn't touch cron and prints the line it would have used (on Windows, the command for the scheduler task instead). Run `php artisan schedule:run` every minute yourself, or keep `php artisan schedule:work` running as a supervised process:

```bash
php artisan yarm:install --viaf=on --scheduler=external
```

On native Windows, a Task Scheduler task runs `schedule:run` every minute, as described in [Background imports and the scheduler](installation/windows.md#background-imports-and-the-scheduler).

### Change the choice later

```bash
php artisan yarm:configure-viaf on
php artisan yarm:configure-viaf off
```

The command accepts the same `--app-user` and `--scheduler` options and clears the configuration cache. If queue workers run, restart them afterwards with `php artisan queue:restart`.

Switching off keeps the scheduler line in the crontab, because it is Laravel's general scheduler, and keeps the recorded budget and pending retries. Nothing is scheduled for VIAF while it is off.

### Check the setup

```bash
php artisan schedule:list
php artisan yarm:retry-viaf --status
sudo -u www-data php artisan yarm:prepare-viaf --check
```

With VIAF on, `schedule:list` shows `yarm:retry-viaf`, and `yarm:retry-viaf --status` shows the requests counted today and in the last 30 days, and the pending retries. `yarm:prepare-viaf --check` checks, without changing anything, that the given user can use the budget folder. Replace `www-data` with the user that runs PHP.

### Several applications on one server

By default, each application records its budget in its own `storage/app/yarm/viaf/budget.json`. Applications on the same server share VIAF's allowance, so they must also share one budget file. Run this in each application, as `root`:

```bash
php artisan yarm:configure-viaf on --ledger=/var/lib/yarm/viaf/budget.json --app-user=www-data
```

This saves `YARM_VIAF_BUDGET_PATH` in `.env` and creates `/var/lib/yarm/viaf` for the group `www-data` with mode `2770`. Every user that runs YARM commands for these applications must be able to read and write that folder; a deploy user outside the group can't use it. If `/var/lib/yarm/viaf/budget.json` already exists, YARM uses it without this setting.

### Existing installations

Updates keep the current choice. An installation that has neither `YARM_VIAF_ENABLED` nor the older `YARM_VIAF` in `.env` counts as on, as before. If VIAF is on and no scheduler is found, `yarm:install` reports `Scheduler: not_configured` and prints the cron line, but doesn't add it. Then either run `php artisan yarm:configure-viaf on` to set up the scheduler, or `php artisan yarm:configure-viaf off`.

The older `YARM_VIAF` setting is still read when `YARM_VIAF_ENABLED` is missing. When both are set, `YARM_VIAF_ENABLED` wins.

## GND lookups (optional)

From v0.8.61, YARM can complete the data of imported people from the Integrated Authority File (GND) and from the Wikidata item that the GND record links to. It is switched off unless you enable it, and it works with or without [VIAF lookups](#viaf-lookups-optional).

When GND lookups are **on**:

- when an import or an optional package looks up a person with a GND ID, depending on the import source, YARM reads the GND record from `lobid.org`. If the record links to exactly one Wikidata item, YARM also reads that item from `www.wikidata.org`;
- YARM fills in empty fields only, such as birth and death year, gender, alternative names, links, the image, and the VIAF, Wikidata, ISNI, and ORCID IDs. Existing values are kept, and differences are recorded in the person's information together with the source;
- YARM sends no VIAF request for the person when it saved the GND data, when the data was already there, or when the GND lookup is postponed. In the other cases, for example when the GND has no such person or YARM can't use the GND data, YARM continues with VIAF, if VIAF lookups are on. People without a GND ID are looked up in VIAF as before;
- if the data doesn't fit into the person's information, as for some very well-known people, YARM doesn't save the GND data;
- records that were found are kept in the cache for seven days. YARM sends at most 60 requests per minute to `lobid.org` and waits when the service asks it to. Deferred lookups are kept and retried by `php artisan yarm:retry-gnd`, which Laravel's scheduler runs every five minutes. Imports still finish.

When GND lookups are **off**, YARM sends no GND requests and schedules no retries. Recorded requests and pending retries are kept.

### Before you switch it on

- The default cache store must be persistent, for example `database` or `file`. With `array` or `null`, the command stops with "GND-first requires a persistent cache store."
- The server must be able to reach `https://lobid.org` and `https://www.wikidata.org`.
- Laravel's scheduler must run every minute, as for [VIAF lookups](#what-enabling-does). One scheduler is enough for both.
- If they are installed, `yarm/lod` must be 0.4.6 or newer and `yarm/adminnames` 0.3.8 or newer. Composer refuses older versions. No optional package is required.

### Switch it on or off

| Command | Result |
| --- | --- |
| `php artisan yarm:install` | Keeps the current choice; the default is off. It doesn't ask |
| `php artisan yarm:install --gnd=on` | On |
| `php artisan yarm:install --gnd=off` | Off |
| `php artisan yarm:configure-gnd on` | On |
| `php artisan yarm:configure-gnd off` | Off |
| `php artisan yarm:configure-gnd keep` | Keeps the choice and checks the setup |

Switching on creates the folder `storage/app/yarm/gnd`, checks that the user running the command can create and replace files in it, sets up the scheduler, and saves `YARM_GND_FIRST_ENABLED` in `.env`. The previous `.env` is backed up first, in `storage/app/yarm/config-backups`. Run the command as the user that runs PHP or as your deploy user; as `root`, it stops and asks for `--app-user=www-data` (or your PHP user). Always use the same user: after a run as your deploy user, a run as `root` stops with "Cron backup failed.", because the folder with the crontab backups belongs to the first user.

Without cron, the command stops with "No crontab command is available" and doesn't change the setting. In containers and on systems without cron, use `--scheduler=external`. YARM then doesn't touch cron and prints the line it would have used.

If queue workers run, restart them afterwards with `php artisan queue:restart`.

`yarm:configure-gnd` also accepts:

| Option | Meaning |
| --- | --- |
| `--requests-per-minute=30` | Requests per minute, from 1 to 6000 |
| `--ledger=/var/lib/yarm/gnd/requests.json` | Absolute path of the file in which YARM counts its GND requests. Use the same file in all applications on one server. It must not be one of the VIAF files. The folder must exist, or the user must be able to create it. For this example, run the command as `root` with `--app-user=www-data`; every user that runs YARM commands must then be able to write to the folder |

### Check the setup

```bash
php artisan schedule:list
php artisan yarm:retry-gnd --status
sudo -u www-data php artisan yarm:prepare-gnd --check
```

With GND lookups on, `schedule:list` shows `yarm:retry-gnd`. `yarm:retry-gnd --status` shows the number of retries by status, or `[]` when there are none. `yarm:prepare-gnd --check` checks, without changing anything, that the given user can use the folder. Replace `www-data` with the user that runs PHP.

## Production preparation

After the application has been tested:

```bash
php artisan optimize:clear
php artisan config:cache
php artisan view:cache
```

After running these commands as `root`, recreate any missing runtime
directories (the `mkdir` commands in [File permissions](#file-permissions)) and
restore the permissions with the approach you use: the ownership commands from
[File permissions](#file-permissions), or the `setfacl` commands from
[step 8 of the Ubuntu guide](installation/ubuntu.md#8-set-the-file-permissions).
Verify the result through the web application, because a successful root-run
cache build does not prove that PHP-FPM can write runtime cache entries.

Set `APP_ENV=production` and `APP_DEBUG=false`, configure a scheduler if the host application needs one, and arrange regular database and upload backups.

Do not run `php artisan yarm:install --force` as a routine update step. `--force` intentionally overwrites published YARM files and is useful only when you have reviewed that consequence.
