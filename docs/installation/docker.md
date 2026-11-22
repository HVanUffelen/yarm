# Installing YARM with Docker

This guide runs YARM Core with **Docker Compose**: **Nginx** as the web server,
**PHP 8.4-FPM**, **MySQL 8.4**, and a **queue worker** for background imports.
The same files are meant for Docker Engine on Linux and for Docker Desktop on
Windows and macOS; see [Tested setup](#tested-setup) for what was tested.

Nginx is the web server used and tested in this setup. Apache is not covered
here.

For the full list of requirements, see [Requirements](../requirements.md).
For general installation details and the production checklist, see
[Installation](../INSTALLATION.md).

## Before you start

You need:

- Docker Engine or Docker Desktop, with Docker Compose (`docker compose version`
  must work)
- a terminal with `bash`. On Windows, use an Ubuntu terminal in WSL2 with
  Docker Desktop's WSL integration turned on, and keep the project folder in
  the Linux file system (for example `~/yarm-docker`), not under `/mnt/c`
- port 8080 free on your computer (you can change it, see
  [Common problems](#common-problems))
- about 500 MB of free memory for the containers
- the URL of the YARM Git repository (see
  [Installing without Packagist](../requirements.md#installing-without-packagist))

You don't need PHP, Composer, MySQL, or a web server on your computer. They all
run in containers.

The commands use GNU `sed`, as on Linux and in WSL2. On macOS, write
`sed -i ''` instead of `sed -i`.

## What you set up

| Service | Image | Job |
| --- | --- | --- |
| `nginx` | `nginx:stable` | Web server, reachable on `http://localhost:8080` |
| `php` | built from `php:8.4-fpm` | Runs YARM with PHP-FPM, and runs Composer and Artisan commands |
| `mysql` | `mysql:8.4` | Database, stored in the volume `mysql-data` |
| `queue` | same image as `php` | Queue worker for background imports (started in step 9) |
| `scheduler` | same image as `php` | Laravel's scheduler, only needed for VIAF lookups (step 10, optional) |

The application files live in the folder `app` next to the Docker files, so
you can see and edit them directly. The PHP containers run as your own user
ID, so files they create stay editable on your computer.

## 1. Create the project files

Create a project folder with this layout:

```text
yarm-docker/
├── compose.yaml
└── docker/
    ├── nginx/
    │   └── default.conf
    └── php/
        ├── Dockerfile
        └── php.ini
```

```bash
mkdir -p ~/yarm-docker/docker/nginx ~/yarm-docker/docker/php ~/yarm-docker/app
cd ~/yarm-docker
```

`docker/php/Dockerfile`:

```dockerfile
FROM php:8.4-fpm

# Extensions YARM needs that the base image doesn't include.
# DOM, LibXML, SimpleXML, mbstring, and pdo_sqlite are already built in.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git unzip libicu-dev libzip-dev libxslt1-dev \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" intl zip xsl gd pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/yarm.ini
ENV COMPOSER_HOME=/tmp/composer

# Run PHP as your own user ID, so files in ./app stay editable on the host.
ARG UID=1000
ARG GID=1000
RUN groupmod -o -g "${GID}" www-data \
    && usermod -o -u "${UID}" -g www-data www-data

WORKDIR /var/www/html
USER www-data
```

`docker/php/php.ini`:

```ini
upload_max_filesize = 64M
post_max_size = 64M
memory_limit = 512M
```

`docker/nginx/default.conf`:

```nginx
server {
    listen 80;
    server_name _;
    root /var/www/html/public;
    index index.php;
    client_max_body_size 64m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass php:9000;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

`compose.yaml`:

```yaml
name: yarm

services:
  php:
    build:
      context: ./docker/php
      args:
        UID: ${UID:-1000}
        GID: ${GID:-1000}
    image: yarm-php:8.4
    volumes:
      - ./app:/var/www/html
    depends_on:
      mysql:
        condition: service_healthy
    restart: unless-stopped

  nginx:
    image: nginx:stable
    ports:
      - "${YARM_PORT:-8080}:80"
    volumes:
      - ./app:/var/www/html:ro
      - ./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro
    depends_on:
      - php
    restart: unless-stopped

  queue:
    image: yarm-php:8.4
    command: php artisan queue:work --tries=1 --timeout=0
    volumes:
      - ./app:/var/www/html
    depends_on:
      mysql:
        condition: service_healthy
    restart: unless-stopped
    profiles:
      - worker

  scheduler:
    image: yarm-php:8.4
    command: php artisan schedule:work
    volumes:
      - ./app:/var/www/html
    depends_on:
      mysql:
        condition: service_healthy
    restart: unless-stopped
    profiles:
      - scheduler

  mysql:
    image: mysql:8.4
    environment:
      MYSQL_DATABASE: yarm
      MYSQL_USER: yarm
      MYSQL_PASSWORD: ${DB_PASSWORD:?Set DB_PASSWORD in .env}
      MYSQL_ROOT_PASSWORD: ${DB_ROOT_PASSWORD:?Set DB_ROOT_PASSWORD in .env}
    volumes:
      - mysql-data:/var/lib/mysql
    healthcheck:
      test: ["CMD-SHELL", "mysqladmin ping -h 127.0.0.1 -u root -p\"$$MYSQL_ROOT_PASSWORD\" --silent"]
      interval: 5s
      timeout: 5s
      retries: 30
    restart: unless-stopped

volumes:
  mysql-data:
```

The MySQL port is not published, so the database is only reachable from the
other containers. The queue worker belongs to the `worker` profile and is
started separately once YARM is installed (step 9). The scheduler belongs to
the `scheduler` profile and is only started if you enable VIAF lookups
(step 10).

## 2. Create the settings file

Create a `.env` file in the project folder with your user ID and two random
database passwords:

```bash
cat > .env <<EOF
UID=$(id -u)
GID=$(id -g)
DB_PASSWORD=$(openssl rand -hex 16)
DB_ROOT_PASSWORD=$(openssl rand -hex 16)
EOF
```

The passwords are generated for you and only stored in this file. Keep it
private, and don't commit it to a Git repository.

## 3. Build the PHP image

```bash
docker compose build
```

The first build takes a few minutes. It ends with:

```text
✔ Image yarm-php:8.4 Built
```

Check the PHP version and the extensions:

```bash
docker compose run --rm --no-deps php php -v
docker compose run --rm --no-deps php php -m | grep -iE '^(dom|gd|intl|libxml|simplexml|xsl|zip|pdo_mysql)$'
```

`php -v` must show `PHP 8.4`, and the second command must list all eight
extensions.

## 4. Create the Laravel application

```bash
docker compose run --rm --no-deps php composer create-project laravel/laravel:^12 .
```

This installs Laravel into `app`. The output ends with
`Application key set successfully` and a few migrations for Laravel's default
SQLite database, which YARM doesn't use. Check that the files belong to your
user:

```bash
ls -la app
```

## 5. Connect the application to MySQL and start the containers

Set the database connection and the application address in `app/.env`. This
copies the database password from the `.env` file of step 2:

```bash
DBPASS=$(grep '^DB_PASSWORD=' .env | cut -d= -f2)
sed -i \
  -e 's/^DB_CONNECTION=.*/DB_CONNECTION=mysql/' \
  -e 's/^# *DB_HOST=.*/DB_HOST=mysql/' \
  -e 's/^# *DB_PORT=.*/DB_PORT=3306/' \
  -e 's/^# *DB_DATABASE=.*/DB_DATABASE=yarm/' \
  -e 's/^# *DB_USERNAME=.*/DB_USERNAME=yarm/' \
  -e "s/^# *DB_PASSWORD=.*/DB_PASSWORD=$DBPASS/" \
  -e 's#^APP_URL=.*#APP_URL=http://localhost:8080#' \
  app/.env
grep -n '^DB_\|^APP_URL\|^QUEUE' app/.env | sed 's/PASSWORD=.*/PASSWORD=(hidden)/'
```

The output must show `DB_CONNECTION=mysql`, `DB_HOST=mysql`, `DB_DATABASE=yarm`,
`DB_USERNAME=yarm`, a hidden password, and `QUEUE_CONNECTION=database`. The
host is `mysql`, the name of the database service, not `127.0.0.1`.

Start the containers:

```bash
docker compose up -d
docker compose ps
```

The `mysql` service must show `(healthy)`, and `php` and `nginx` must be `Up`.

## 6. Install YARM

YARM is not published on Packagist yet. Until it is, add its Git repository
first:

```bash
docker compose exec php composer config repositories.yarm vcs <repository-url>
docker compose exec php composer require yarm/yarm
docker compose exec php php artisan yarm:install
```

If the repository requires a login, Composer may ask for it. Read the output of
`yarm:install`: it reports the host files it updated, or the manual changes it
needs. It ends with a reminder about background imports, which step 9 covers.

`yarm:install` asks whether to enable VIAF lookups. Answer No (the default).
The `php` container has no cron, so enabling them here would stop with an
error. Step 10 enables them with the scheduler container instead.

`yarm:install` also copies YARM's ready-built browser assets (CSS, JavaScript,
fonts, and images) into `app/public`, so Node.js isn't needed. After a YARM
update, refresh them with `docker compose exec php php artisan yarm:assets`.

YARM provides the application's start page. Remove Laravel's default start
page from `routes/web.php`:

```bash
sed -i "/Route::get('\/', function/,/});/d" app/routes/web.php
```

## 7. Create the database tables, reference data, and an administrator

```bash
docker compose exec php php artisan migrate
docker compose exec php php artisan db:seed --class='Database\Seeders\YarmDatabaseSeeder'
docker compose exec php php artisan yarm:create-admin
```

`yarm:create-admin` asks for a name, an email address, and a password with at
least 12 characters, including uppercase and lowercase letters, a number, and a
symbol. It ends with `Created administrator [...]`.

## 8. Verify the installation

1. Open `http://localhost:8080/login` in a browser. The YARM login page must
   appear.
2. Sign in with the administrator account.
3. Choose **Add**, create a reference with a title, a year, and an author
   (type the author as `Last name, First name`), and save it.
4. Use **Search** to find the reference by its title.

To look at the database directly:

```bash
docker compose exec mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -u root yarm -e "SELECT id, title FROM refs;"'
```

## 9. Enable background imports

Background imports need `QUEUE_CONNECTION=database` (Laravel's default), the
setting `YARM_BACKGROUND_IMPORTS=true`, and a running queue worker:

```bash
echo 'YARM_BACKGROUND_IMPORTS=true' >> app/.env
docker compose exec php php artisan config:clear
docker compose --profile worker up -d
docker compose logs queue
```

The **Import** page now offers to run the import in the background. While an
import runs, `docker compose logs queue` shows lines such as
`Yarm\Yarm\Jobs\ProcessYarmImportRunJob ... DONE`.

From now on, include `--profile worker` when you start or stop the whole
installation, so the worker is included:

```bash
docker compose --profile worker up -d
docker compose --profile worker down
```

## 10. Enable VIAF lookups (optional)

VIAF lookups add authority data, such as VIAF identifiers, to people.
[VIAF lookups](../INSTALLATION.md#viaf-lookups-optional) explains what changes.
They need Laravel's scheduler, which the `scheduler` container runs. Enable
them with `--scheduler=external`, so YARM doesn't look for cron, and start the
container:

```bash
docker compose exec php php artisan yarm:configure-viaf on --scheduler=external
docker compose --profile scheduler up -d
```

The first command must show `"status": "external"`, and `app/.env` then
contains `YARM_VIAF_ENABLED=true`. After a minute, `docker compose logs scheduler`
shows `Running ['artisan' yarm:retry-viaf --limit=25]`. If the worker from
step 9 runs, restart it with `docker compose restart queue`.

From now on, also include `--profile scheduler` when you start or stop the
whole installation:

```bash
docker compose --profile worker --profile scheduler up -d
docker compose --profile worker --profile scheduler down
```

To switch VIAF lookups off again, run
`docker compose exec php php artisan yarm:configure-viaf off`. The scheduler
container can keep running; it then has nothing to do.

## Everyday commands

| Task | Command |
| --- | --- |
| Start | `docker compose --profile worker up -d` |
| Stop (data is kept) | `docker compose --profile worker down` |
| Status | `docker compose --profile worker ps` |
| Logs | `docker compose logs nginx`, `docker compose logs php`, `docker compose logs queue`, `docker compose logs scheduler` |
| Laravel log | `tail -50 app/storage/logs/laravel.log` |
| Artisan command | `docker compose exec php php artisan <command>` |
| Composer command | `docker compose exec php composer <command>` |

With VIAF lookups (step 10), add `--profile scheduler` to the start, stop, and
status commands.

Run Artisan and Composer through `docker compose exec php`, as shown above.
They then run as your user, and the files they create stay writable for PHP.
Don't use `docker compose exec -u root`.

After changing `app/.env`, run `docker compose exec php php artisan config:clear`
and restart the worker with `docker compose restart queue`.

To update YARM, follow [Upgrading](../UPGRADING.md) and run its commands
through `docker compose exec php`. Restart the worker afterwards.

## Persistent storage

| What | Where | Removed by |
| --- | --- | --- |
| Database | Docker volume `yarm_mysql-data` | `docker compose down -v` |
| Application code, `app/.env`, and uploaded files (`app/storage/app`) | Folder `app` on your computer | Deleting the folder |
| PHP image | Docker image `yarm-php:8.4` | `docker image rm yarm-php:8.4`; rebuilt by `docker compose build` |

`docker compose down` removes the containers but keeps the volume, so the
database survives restarts and image rebuilds. **`docker compose down -v`
deletes the database volume.** Only use it if you want to start over.

## Backups

Back up the database and the files together, ideally while nobody is working
in YARM:

```bash
docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -u root --single-transaction yarm' > yarm-backup.sql
tar -czf yarm-files-backup.tar.gz -C app .env storage/app
```

`yarm-backup.sql` contains the database, and `yarm-files-backup.tar.gz`
contains the uploaded files and `app/.env` with the application key. Keep the
project's own `.env` file from step 2 as well. Store backups outside the
project folder, and keep them private because they contain passwords and
personal data.

### Restore

**Restoring replaces the current data.** The `yarm` database is recreated
from the dump, and the file archive overwrites `app/.env` and
files with the same names in `app/storage/app`. Database changes made after the
backup are lost. Files uploaded after the backup stay in `app/storage/app`, but
the restored database no longer refers to them. If in doubt, make a fresh
backup first.

Restore the database and the files together, so they match:

1. Stop the web server and the worker, so that nobody can change data and no
   background job runs during the restore:

   ```bash
   docker compose stop nginx queue
   ```

2. Recreate the database empty, then restore the dump into it. Recreating
   it removes tables that were created after the backup, which the dump alone
   would leave in place:

   ```bash
   docker compose exec mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -u root -e "DROP DATABASE yarm; CREATE DATABASE yarm;"'
   docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -u root yarm' < yarm-backup.sql
   ```

3. Restore the files:

   ```bash
   tar -xzf yarm-files-backup.tar.gz -C app
   ```

4. The archive contains `app/.env`, so clear Laravel's configuration cache:

   ```bash
   docker compose exec php php artisan config:clear
   ```

5. Start the web server and the worker again:

   ```bash
   docker compose --profile worker up -d
   ```

Then sign in and check that the restored records and files are there.

## Before going into production

This guide uses plain HTTP on port 8080. Before real users work with the
installation:

- put HTTPS in front of it, for example with a reverse proxy on the host
- set `APP_ENV=production` and `APP_DEBUG=false` in `app/.env`, then run
  `docker compose exec php php artisan config:clear`
- follow the [production preparation](../INSTALLATION.md#production-preparation)
  steps, running the commands through `docker compose exec php`
- schedule regular backups (see [Backups](#backups))

## Common problems

**`docker compose build` or `up` fails with "Set DB_PASSWORD in .env".** The
`.env` file from step 2 is missing, or you're not in the project folder.

**"Bind for 0.0.0.0:8080 failed: port is already allocated".** Another program
uses port 8080. Add `YARM_PORT=8081` to the project's `.env`, change `APP_URL`
in `app/.env` to `http://localhost:8081`, and run `docker compose up -d` again.

**"SQLSTATE[HY000] [2002] Connection refused" or "getaddrinfo for mysql
failed".** MySQL isn't ready yet, or `DB_HOST` isn't `mysql`. Check
`docker compose ps`; on the first start, MySQL needs a few seconds before it is
`healthy`. Check `app/.env` with the `grep` command from step 5.

**"Access denied for user 'yarm'".** The password in `app/.env` doesn't match
the database. MySQL only reads `DB_PASSWORD` and `DB_ROOT_PASSWORD` when the
volume is created for the first time. If you change them in `.env` afterwards,
the database keeps the old passwords. Put the original password back, or, on a
new installation without data, remove the volume with
`docker compose down -v` and start again.

**"Access denied for user 'root'" from Laravel.** The `DB_` lines in `app/.env`
are still commented out, so Laravel uses its defaults. Run the commands from
step 5 again.

**"Permission denied" in `storage` or `bootstrap/cache`.** The containers don't
run as your user ID. Check `UID` and `GID` in `.env` against `id -u` and
`id -g`, then run `docker compose build` and `docker compose up -d` again.

**Nginx shows "502 Bad Gateway".** The `php` container isn't running. Check it
with `docker compose ps` and `docker compose logs php`.

**Imports don't run in the background.** Check that the worker runs
(`docker compose --profile worker ps`) and that `YARM_BACKGROUND_IMPORTS=true`
is in `app/.env`, then run `config:clear` and `docker compose restart queue`.

**Everything is very slow on Windows.** The project folder is probably under
`/mnt/c`. Move it into the Linux file system of WSL2, for example `~`.

## Tested setup

The guide was tested on 6 October 2026 on two systems, each time from a new
project folder. No containers, images, or volumes of this project existed
beforehand.

Because the YARM repository is not public yet, both tests added a local
Compose override that made a local copy of the repository available in the
`php` container, and used its path as `<repository-url>`. All other steps were
run as written.

### Windows with Docker Desktop

| Item | Version |
| --- | --- |
| Host | Windows 11, Docker Desktop 4.79.0 (Docker Engine 29.5.3); commands run in Ubuntu 24.04.4 LTS under WSL2 |
| PHP | 8.4.26 (`php:8.4-fpm` image, built as in step 1) |
| Web server | Nginx 1.30.5 (`nginx:stable` image) |
| Database | MySQL 8.4.11 (`mysql:8.4` image) |
| Composer | 2.10.3 (from the `composer:2` image) |
| Laravel | 12.69.3 |
| YARM | Release `v0.8.12`, installed from a local copy of its Git repository |

Results:

- Steps 1–8 worked as written. The PHP files in `app` belonged to the host
  user, the administrator could sign in through Nginx, and creating a reference
  and finding it with **Search** worked. Signing in also worked with the email
  address typed with a capital letter.
- **Background imports (step 9):** a RIS file with two records was imported in
  the background. The worker container processed the job, the status page
  reported 2 imported records, and both were in the database.
- **Persistence:** after `docker compose --profile worker down` and `up -d`,
  all containers came back and all references were still there.
- **Backup and restore:** the backup commands created a database dump and a
  file archive. After the database had been rebuilt for the next test,
  restoring the dump brought back the original references. The complete
  [restore procedure](#restore) was then run as written: a reference created
  after the backup was gone afterwards, the backed-up references were back,
  and the web server and worker started again. On 7 October 2026, recreating
  the database before the import (step 2 of the restore) was tested as well:
  a table created after the backup was removed, and the application worked
  again with the `yarm` user.
- **Reference-data IDs:** the database was rebuilt with
  `php artisan migrate:fresh`, and before seeding, the lookup tables were set
  to start at unusual IDs, as in the
  [Ubuntu test](ubuntu.md#later-tests-on-the-same-server) (`statuses` 101,
  `types` 205, `roles` 311, `genres` 420, `formats` 530, `styles` 640,
  `licenses` 750, `identifier_types` 860, `groups` 970, `roles4users` 1080,
  `places` 5001, `languages` 9901). The **Auto-checked** status, added by a
  migration, took ID 1. After seeding and creating an administrator, a
  reference was created and found with **Search**, and it was saved with the
  status **Checked** (ID 101), the type **Book Whole**, and the author role.

### Linux with Docker Engine

| Item | Version |
| --- | --- |
| Host | Ubuntu 24.04.4 LTS server (1 CPU, 1 GB RAM), Docker Engine 29.8.2 and Docker Compose v5.6.0 from Docker's package source |
| PHP, web server, database | Same images as above: PHP 8.4.26, Nginx 1.30.5, MySQL 8.4.11 |
| Laravel | 12.69.3 |
| YARM | Release `v0.8.12`, installed from a local copy of its Git repository |

`APP_URL` was set to the server's address with port 8080. Steps 1–9 worked as
written: the PHP files in `app` belonged to the deploy user, the administrator
could sign in through Nginx, creating a reference and finding it with
**Search** worked, the worker container imported the two-record RIS file in
the background, and all references were still there after
`docker compose --profile worker down` and `up -d`.

The server also runs the installation from the [Ubuntu guide](ubuntu.md).
Because it has only 1 GB of RAM, that installation's MySQL server and PHP-FPM
were stopped during the Docker test to leave enough memory. The running
containers then used about 500 MB.

### Retest with v0.8.34: VIAF lookups

On 28 October 2026, the guide was followed in a new project on Windows with
Docker Desktop (Docker Engine 29.5.3) and YARM `v0.8.34`. Steps 1–9 worked.
Without a terminal, `yarm:install` took the default No and wrote
`YARM_VIAF_ENABLED=false` to `app/.env`.

In the `php` container, which has no cron, `yarm:configure-viaf on` stopped
with "No crontab command is available" and left `app/.env` unchanged. With
`--scheduler=external`, it reported `"status": "external"`, saved
`YARM_VIAF_ENABLED=true`, and created the budget folder for `www-data`. A
`scheduler` service defined as in step 1 ran `yarm:retry-viaf` every minute,
together with the worker. After `yarm:configure-viaf off`, the scheduler kept running
with no tasks.

**Update from v0.8.31.** The installation was set back to `v0.8.31`, without
VIAF settings and with a cached configuration, and updated with steps 3 and 4
of the Docker commands in [Updating YARM](update.md#docker-and-windows). All
commands worked and the login page returned 200. As intended for existing installations, VIAF
stayed on, and `yarm:install` reported `Scheduler: not_configured`.

### Not tested

Docker Desktop on macOS, HTTPS, SQLite in Docker, restoring uploaded files
(the test installation had none), and installing YARM from a repository that
requires a login. Backup, restore,
and the reference-data ID test were only run on Windows.
