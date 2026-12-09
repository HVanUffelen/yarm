# Installing YARM on Ubuntu

This guide installs YARM Core on a clean **Ubuntu 24.04 LTS** server, with
**Nginx** and **PHP-FPM** as the web server and either **SQLite** or
**MySQL 8.4** as the database.

For the full list of requirements, see [Requirements](../requirements.md).
For general installation details and the production checklist, see
[Installation](../INSTALLATION.md).

## Before you start

You need:

- a server with a clean Ubuntu 24.04 LTS installation
- a user account with `sudo` rights (this guide calls it the deploy user)
- the server's address, for example `203.0.113.10` or `yarm.example.org`

The application files belong to the deploy user. Nginx and PHP-FPM run as the
`www-data` user and only get write access where they need it (see
[step 8](#8-set-the-file-permissions)).

## 1. Install the system packages

Ubuntu 24.04 ships PHP 8.3, but YARM needs PHP 8.4. Install PHP 8.4 together
with Nginx and the other tools. PHP 8.4 comes from
[packages.sury.org](https://deb.sury.org/), the package source of Ondřej Surý,
the Debian maintainer of PHP. The third command runs his script, which adds the
package source and its signing key:

```bash
sudo apt update
sudo apt install -y ca-certificates curl
curl -sSL https://packages.sury.org/php/README.txt | bash
sudo apt install -y nginx php8.4-fpm php8.4-cli php8.4-xml php8.4-intl \
    php8.4-zip php8.4-gd php8.4-mbstring php8.4-curl php8.4-sqlite3 \
    php8.4-mysql unzip git
```

`php8.4-xml` provides the DOM, LibXML, SimpleXML, and XSL extensions.
`php8.4-sqlite3` and `php8.4-mysql` provide the database drivers; you only need
the one for the database you choose.

If PHP on this server came from the older `ppa:ondrej/php` package source,
switch to packages.sury.org. That package source was frozen in November 2026
and gets no more updates, including security fixes. These are the commands
from the maintainer's
[migration announcement](https://launchpad.net/~ondrej/+archive/ubuntu/php)
(section "MIGRATION"); the installed PHP packages stay as they are and get
their next updates from packages.sury.org:

```bash
sudo apt update
sudo apt install debsuryorg-repository-php
sudo add-apt-repository --remove ppa:ondrej/php
sudo apt update
```

If `apt update` asks whether to accept that the package source changed its
`Label` value, answer `y`.

The installation may also report a pending kernel upgrade and suggest
rebooting. That comes from earlier system updates and does not affect YARM; you
can reboot at a convenient time.

Check the version:

```bash
php -v
```

It must show `PHP 8.4`.

## 2. Install Composer

```bash
cd ~
curl -sS https://getcomposer.org/installer -o composer-setup.php
php composer-setup.php
sudo mv composer.phar /usr/local/bin/composer
rm composer-setup.php
composer --version
```

## 3. Prepare the database

Choose **one** of the two options.

### Option A: SQLite

SQLite needs no database server. Laravel creates the database file in step 4.
SQLite is suitable for evaluation, personal installations, and smaller
deployments.

### Option B: MySQL 8.4

MySQL is recommended for larger multi-user installations. Ubuntu 24.04 ships
MySQL 8.0, so install MySQL 8.4 from MySQL's own package source.

Find the name of the current `mysql-apt-config` package on
[repo.mysql.com](https://repo.mysql.com/):

```bash
curl -s https://repo.mysql.com/ | grep -o 'mysql-apt-config_[0-9.-]*_all\.deb' | sort -V | tail -1
```

Download and install it, using the name that the command printed:

```bash
cd /tmp
curl -LO https://repo.mysql.com/mysql-apt-config_0.8.40-1_all.deb
sudo apt install -y ./mysql-apt-config_0.8.40-1_all.deb
```

A **Package configuration** screen opens. Select **MySQL Server & Cluster**,
choose **mysql-8.4-lts**, and then select **Ok**. Then install the server:

```bash
sudo apt update
sudo apt install -y mysql-server
mysql --version
```

During the installation, a screen asks for a MySQL root password. Leave it
empty and select **Ok**. MySQL's administrator account then only works through
`sudo mysql` on the server itself, which is what the next commands use.

`mysql --version` must show `8.4`.

Create a database and a user that only has access to it. Open the MySQL
console:

```bash
sudo mysql
```

and run these statements. Replace `change-this` with a strong password of your
own, and keep it for step 4:

```sql
CREATE DATABASE yarm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'yarm'@'localhost' IDENTIFIED BY 'change-this';
GRANT ALL PRIVILEGES ON yarm.* TO 'yarm'@'localhost';
exit
```

Each statement must report `Query OK`. Typing the password in the console
keeps it out of your shell history. Avoid `'`, `"`, `#`, `$`, and spaces in
the password, because they need extra quoting here and in `.env`.

To change the password later, run
`ALTER USER 'yarm'@'localhost' IDENTIFIED BY 'new-password';` in the same
console. To test it, run `mysql -u yarm -p` and type the password.

## 4. Create the Laravel application

Create the application in `/var/www/yarm`, owned by the deploy user and the
`www-data` group:

```bash
sudo mkdir -p /var/www/yarm
sudo chown "$USER":www-data /var/www/yarm
composer create-project laravel/laravel:^12 /var/www/yarm
cd /var/www/yarm
```

Set the application address in `.env`. Replace the address with your server's:

```bash
sed -i 's#^APP_URL=.*#APP_URL=http://203.0.113.10#' .env
```

For **MySQL**, also set the database connection in `.env`. The file is hidden,
so `ls` only shows it with `ls -a`. Open it with `nano .env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=yarm
DB_USERNAME=yarm
DB_PASSWORD=change-this
```

Laravel's `.env` already contains these lines, but most are commented out
with `#` and contain example values (`laravel`, `root`). Remove the `#`, and
replace the values with the ones above and the password from step 3.

Check every line carefully. If a `DB_` line stays commented out, Laravel
doesn't report it. It silently uses its built-in default instead (for example
the user `root` and the database `laravel`), and step 6 then fails with
"Access denied for user 'root'@'localhost'".

For **SQLite**, keep Laravel's default settings.

Check which database Laravel uses:

```bash
php artisan config:clear
php artisan config:show database
```

The `default` value must be `sqlite` or `mysql`, matching your choice. For
MySQL, the `connections ⇁ mysql` entries must also show `yarm` as the database
and the username.

## 5. Install YARM

Composer installs YARM from [Packagist](https://packagist.org/packages/yarm/yarm):

```bash
composer require yarm/yarm
php artisan yarm:install
```

If Composer can't use Packagist, install YARM from its Git repository instead,
as described in
[Installing without Packagist](../requirements.md#installing-without-packagist).

Read the output of `yarm:install`: it reports the host files it updated, or the
manual changes it needs.

`yarm:install` asks whether to enable VIAF lookups. Answer No (the default)
for now. If you want them, enable them after the installation, as described in
[VIAF lookups (optional)](#viaf-lookups-optional).

YARM provides the application's start page. Remove Laravel's default start
page from `routes/web.php`:

```bash
sed -i "/Route::get('\/', function/,/});/d" routes/web.php
```

## 6. Create the database tables and reference data

```bash
php artisan migrate
php artisan db:seed --class='Database\Seeders\YarmDatabaseSeeder'
```

## 7. Create an administrator

```bash
php artisan yarm:create-admin
```

It asks for a name, an email address, and a password with at least 12
characters, including uppercase and lowercase letters, a number, and a symbol.
Because the site is reachable over the network, choose a strong password.

## 8. Set the file permissions

The deploy user owns all files. Nginx and PHP-FPM run as `www-data` and may
read the application. Both the deploy user and `www-data` need write access to
these locations:

| Location | Why write access is needed |
| --- | --- |
| `storage` | Logs, sessions, cache, compiled views, and uploaded files |
| `bootstrap/cache` | Laravel's cached configuration and services |
| `database` and `database/database.sqlite` (SQLite only) | SQLite writes the database file and creates temporary files next to it |

New files keep appearing in these locations while YARM runs. PHP-FPM creates
them as `www-data`, and Artisan commands that you run create them as the deploy
user. Normal permissions only cover the files that exist now, so a file created
later by one user may not be writable by the other, which leads to "500 Server
Error" pages. Default access control lists (ACLs) solve this: every new file
and folder in these locations is automatically writable by both users.

```bash
cd /var/www/yarm
sudo apt install -y acl
sudo setfacl -R -m u:www-data:rwX -m u:"$USER":rwX storage bootstrap/cache
sudo setfacl -dR -m u:www-data:rwX -m u:"$USER":rwX storage bootstrap/cache
```

The first `setfacl` command covers the existing files; the second, with `-d`,
sets the defaults for files created later.

For **SQLite**, also:

```bash
sudo setfacl -m u:www-data:rwX -m u:"$USER":rwX database database/database.sqlite
sudo setfacl -d -m u:www-data:rwX -m u:"$USER":rwX database
```

Run Artisan commands as the deploy user, without `sudo`, so that new files get
the expected owner. Don't make any of these locations world-writable.

## 9. Configure Nginx

Create the site configuration:

```bash
sudo nano /etc/nginx/sites-available/yarm
```

with this content. Replace `server_name` with your server's address:

```nginx
server {
    listen 80;
    server_name 203.0.113.10;
    root /var/www/yarm/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable the site, disable Nginx's default site, check the configuration, and
reload Nginx:

```bash
sudo ln -s /etc/nginx/sites-available/yarm /etc/nginx/sites-enabled/yarm
sudo rm /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx
```

`nginx -t` must report that the configuration test is successful.

If the `ufw` firewall is active, allow web traffic:

```bash
sudo ufw allow 'Nginx HTTP'
```

## 10. Verify the installation

1. Open `http://<your-server-address>/login` in a browser. The YARM login page
   must appear.
2. Sign in with the administrator account.
3. Choose **Add**, create a reference with a title, a year, and an author
   (type the author as `Last name, First name`), and save it.
4. Use **Search** to find the reference by its title.

## VIAF lookups (optional)

VIAF lookups add authority data, such as VIAF identifiers, to people. YARM
then needs cron, which runs Laravel's scheduler every minute.
[VIAF lookups](../INSTALLATION.md#viaf-lookups-optional) explains what changes.

Ubuntu Server runs cron by default. Check it:

```bash
systemctl is-active cron
```

If it doesn't show `active`, install and start it:

```bash
sudo apt install -y cron
sudo systemctl enable --now cron
```

Enable VIAF lookups as the deploy user, without `sudo`:

```bash
cd /var/www/yarm
php artisan yarm:configure-viaf on
crontab -l
```

`crontab -l` must show a line with `artisan schedule:run` for `/var/www/yarm`.
The ACLs from step 8 also give `www-data` access to the new budget folder.
Check it, and check that the retries are scheduled:

```bash
sudo -u www-data php artisan yarm:prepare-viaf --check
php artisan schedule:list
```

The first command must show `"enabled": true`, and the second
`yarm:retry-viaf`. If you use a queue worker, restart it with
`php artisan queue:restart`. To switch VIAF lookups off again, run
`php artisan yarm:configure-viaf off`.

## Before going into production

This guide uses plain HTTP. Before real users work with the installation,
configure HTTPS, set `APP_ENV=production` and `APP_DEBUG=false` in `.env`, and
follow the [production preparation](../INSTALLATION.md#production-preparation)
steps. Background imports also need a queue worker; see the
[queue worker guide](../../README_QUEUE_WORKER.md).

## Common problems

**The page shows "500 Server Error" or a permission error.** Check the
permissions from step 8, and check that no Artisan command was run with
`sudo`. If one was, run the `setfacl` commands from step 8 again; see also
[production preparation](../INSTALLATION.md#production-preparation). The
Laravel log is in `storage/logs/laravel.log`.

**Nginx shows "502 Bad Gateway".** PHP-FPM is not running or the socket path
is wrong. Check it with `sudo systemctl status php8.4-fpm`.

**The page doesn't load at all.** Check that Nginx is running
(`sudo systemctl status nginx`) and that a firewall allows port 80.

**"Access denied for user 'root'@'localhost'" (MySQL).** Laravel is using its
example values, so the `DB_USERNAME` and `DB_DATABASE` lines in `.env` are
still commented out or unchanged. Fix them (step 4) and run
`php artisan config:clear`. If the error names the `yarm` user, the password
in `.env` doesn't match the MySQL password.

**"attempt to write a readonly database" (SQLite).** `www-data` needs write
access to both the `database` folder and `database/database.sqlite` (step 8).

## Tested setup

### Original installation test

This guide was followed step by step on 2 October 2026, with **SQLite**, on a
clean server where no PHP, web server, or database was installed:

| Item | Version |
| --- | --- |
| Ubuntu | Ubuntu 24.04.4 LTS server |
| PHP | 8.4.26, with PHP-FPM |
| Web server | Nginx 1.24 |
| Composer | 2.10.3 (official installer) |
| Laravel | 12.69.3 |
| YARM | Release `v0.8.11`, installed from a local copy of its Git repository |
| Database | SQLite |

The login page loaded through Nginx, the administrator could sign in, and
creating a reference and finding it with **Search** worked. The `ufw` firewall
was inactive on the test server. This test used the earlier version of step 8,
which set group permissions with `chgrp` and `chmod` instead of ACLs. Two
problems were found; see
[Issues found during testing](#issues-found-during-testing).

### Later tests on the same server

These tests continued on the same server and installation, still with YARM
`v0.8.11`.

**MySQL (2 October 2026).** MySQL **8.4.11** was installed with
`mysql-apt-config` 0.8.40-1 (Option B), and the application was switched to it
with the step 4 `.env` settings. Migrations, seeding, and creating the
administrator worked; signing in, creating a reference, and finding it with
**Search** worked, and the reference was confirmed in the MySQL `refs` table.

**Reference-data IDs (2 October 2026).** This test checked that YARM finds
reference data by name and not by fixed numeric IDs. The MySQL database was
rebuilt with `php artisan migrate:fresh`. Before seeding, each lookup table was
set to start at an unusual ID with `ALTER TABLE ... AUTO_INCREMENT`:

| Table | First ID |
| --- | ---: |
| `statuses` | 101 |
| `types` | 205 |
| `roles` | 311 |
| `genres` | 420 |
| `formats` | 530 |
| `styles` | 640 |
| `licenses` | 750 |
| `identifier_types` | 860 |
| `groups` | 970 |
| `roles4users` | 1080 |
| `places` | 5001 |
| `languages` | 9901 |

The migration that adds the **Auto-checked** status runs before seeding, so it
took ID 1, and the seeded statuses followed from 101 (**Checked** = 101). The
status order therefore also differed from a normal installation. After
`YarmDatabaseSeeder` and `yarm:create-admin`, a reference was created in the
browser with a title, a year, and an author, and found with **Search**. In the
database it was saved with the status **Checked**, the type **Book Whole**, and
the author role **author**, so the workflow did not depend on the default IDs.

**File permissions with ACLs (5 October 2026).** The ACL commands from step 8
were applied to the running installation. A file created by the deploy user
could be written by `www-data`, a file created by `www-data` could be written
by the deploy user, `php artisan view:cache` worked as the deploy user, and
signing in still worked. The same write test passed for the `database` folder.

### Retest with v0.8.12

On 6 October 2026, the installation on the same server was removed with the
steps in [Removing YARM](uninstall.md) and installed again with this guide,
using **SQLite** and YARM `v0.8.12`. PHP, Nginx, and Composer were already
installed, so the retest started at step 3. Steps 3–10 worked as written:

- `yarm:create-admin` stored the email address typed as `Admin@example.org`
  in lower case, and signing in with capital letters worked.
- Creating a reference and finding it with **Search** worked.
- Importing a RIS file with two records worked, and importing the same file
  again reported both records as already in the database.

### Retest with v0.8.34: VIAF lookups

On 28 October 2026, the guide was followed in a fresh Ubuntu 24.04 container
with **SQLite**, PHP 8.4.26, and YARM `v0.8.34`. Steps 1–10 worked. Without a
terminal, `yarm:install` showed the VIAF question, took the default No, and
wrote `YARM_VIAF_ENABLED=false` to `.env`; no cron line and no budget folder
were created.

The container had no cron. `yarm:configure-viaf on` stopped with "No crontab
command is available" and left `.env` unchanged. After installing and starting
cron, it worked as the deploy user: it added one `schedule:run` line to the
deploy user's crontab and saved `YARM_VIAF_ENABLED=true`. With the ACLs from
step 8, `www-data` and the deploy user could both use the budget folder, in
either order: enabled during `yarm:install --viaf=on` before step 8, or later
with `yarm:configure-viaf on`. `schedule:list` showed `yarm:retry-viaf`, and
`schedule:run` ran it. Running the command again reused the existing cron line.
`yarm:configure-viaf off` saved `YARM_VIAF_ENABLED=false` and removed the
retries from the schedule; the cron line stayed. Run as `root`, the check
stopped and asked for `--app-user`.

### Retest with packages.sury.org (7 December 2026)

After the switch of step 1 from `ppa:ondrej/php` to packages.sury.org, the
automated check (see [Validating the installation guides](validation.md)) ran
the guide in fresh Ubuntu 24.04.4 containers, once with **SQLite** and once
with **MySQL 8.4.11**. Both passed with PHP 8.4.28 from packages.sury.org,
Laravel 12.75.0, and YARM `v0.8.68`. Step 1 also worked for a deploy user with
`sudo` and for `root`.

The switch for existing installations was tested in an Ubuntu 24.04 container
that had PHP 8.4 from `ppa:ondrej/php`: after the maintainer's commands, the
PPA was removed, no package was removed, and the next PHP update came from
packages.sury.org.

### Not tested

HTTPS was not tested with this guide. The maintainers run four YARM
installations with HTTPS in production.

## Issues found during testing

The original installation test used YARM `v0.8.11` with SQLite and found two
problems. Both were reported to the maintainers and are fixed in `v0.8.12`:

- Signing in failed if the email address was typed with capital letters. With
  `v0.8.11`, the workaround is to type the email address in lower case.
- Importing a record that has a source library could fail with an SQL error
  (`like binary`).

The [retest with `v0.8.12`](#retest-with-v0812) confirmed the sign-in fix. The
import fix was not specifically retested, because the test file had no
source-library identifiers.
