# Installing YARM

## Requirements

- PHP 8.4 or newer
- Laravel 12
- SQLite or MySQL 8.4
- Composer
- PHP extensions: DOM, GD, Intl, LibXML, SimpleXML, XSL, and ZIP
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

Small imports can run in the request. Background imports require a queue connection and a continuously running worker. Set `QUEUE_CONNECTION=database`, run the migrations, and follow the [queue worker guide](../README_QUEUE_WORKER.md).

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
