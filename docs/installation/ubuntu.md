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

Ubuntu 24.04 ships PHP 8.3, but YARM needs PHP 8.4. Install PHP 8.4 from the
widely used `ondrej/php` package source, together with Nginx and the other
tools:

```bash
sudo apt update
sudo apt install -y software-properties-common
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y nginx php8.4-fpm php8.4-cli php8.4-xml php8.4-intl \
    php8.4-zip php8.4-gd php8.4-mbstring php8.4-curl php8.4-sqlite3 \
    php8.4-mysql unzip git curl
```

`php8.4-xml` provides the DOM, LibXML, SimpleXML, and XSL extensions.
`php8.4-sqlite3` and `php8.4-mysql` provide the database drivers; you only need
the one for the database you choose.

`add-apt-repository` may print a notice that this package source is moving to
`packages.sury.org`. It still works for Ubuntu 24.04, so you can continue.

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

For **SQLite**, keep Laravel's default settings.

Check which database Laravel uses:

```bash
php artisan config:clear
php artisan config:show database
```

The `default` value must be `sqlite` or `mysql`, matching your choice.

## 5. Install YARM

YARM is not published on Packagist yet. Until it is, add its Git repository
first, as described in
[Installing without Packagist](../requirements.md#installing-without-packagist):

```bash
composer config repositories.yarm vcs <repository-url>
composer require yarm/yarm
php artisan yarm:install
```

Read the output of `yarm:install`: it reports the host files it updated, or the
manual changes it needs.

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

The deploy user owns all files. The `www-data` group, which Nginx and PHP-FPM
use, may read the application and write only to these locations:

| Location | Why `www-data` needs write access |
| --- | --- |
| `storage` | Logs, sessions, cache, compiled views, and uploaded files |
| `bootstrap/cache` | Laravel's cached configuration and services |
| `database` and `database/database.sqlite` (SQLite only) | SQLite writes the database file and creates temporary files next to it |

```bash
cd /var/www/yarm
sudo chgrp -R www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

For **SQLite**, also:

```bash
sudo chgrp www-data database database/database.sqlite
sudo chmod g+w database database/database.sqlite
```

Don't make any of these locations world-writable.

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
2. Sign in with the administrator account. Type the email address in lower
   case (see [Known issues](#known-issues)).
3. Choose **Add**, create a reference with a title, a year, and an author
   (type the author as `Last name, First name`), and save it.
4. Use **Search** to find the reference by its title.

## Before going into production

This guide uses plain HTTP. Before real users work with the installation,
configure HTTPS, set `APP_ENV=production` and `APP_DEBUG=false` in `.env`, and
follow the [production preparation](../INSTALLATION.md#production-preparation)
steps. Background imports also need a queue worker; see the
[queue worker guide](../../README_QUEUE_WORKER.md).

## Common problems

**The page shows "500 Server Error" or a permission error.** Check the
permissions from step 8. The Laravel log is in `storage/logs/laravel.log`.

**Nginx shows "502 Bad Gateway".** PHP-FPM is not running or the socket path
is wrong. Check it with `sudo systemctl status php8.4-fpm`.

**The page doesn't load at all.** Check that Nginx is running
(`sudo systemctl status nginx`) and that a firewall allows port 80.

**"Access denied for user 'root'@'localhost'" (MySQL).** Laravel is using its
example values, so the `DB_USERNAME` and `DB_DATABASE` lines in `.env` are
still commented out or unchanged. Fix them (step 4) and run
`php artisan config:clear`. If the error names the `yarm` user, the password
in `.env` doesn't match the MySQL password.

**"attempt to write a readonly database" (SQLite).** The `www-data` group needs
write access to both the `database` folder and `database/database.sqlite`
(step 8).

## Tested setup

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

Every step worked as written: the login page loaded through Nginx, the
administrator could sign in, and creating a reference and finding it with
**Search** worked, which also confirmed the file permissions. The `ufw`
firewall was inactive on the test server.

**MySQL** was then tested on the same server, on the same day: MySQL
**8.4.11** was installed with `mysql-apt-config` 0.8.40-1 (Option B), and the
application was switched to it with the step 4 `.env` settings. Migrations,
seeding, and creating the administrator worked; signing in, creating a
reference, and finding it with **Search** worked, and the reference was
confirmed in the MySQL `refs` table.

**Reference-data IDs** were then checked on MySQL, to confirm that YARM finds
reference data by name and not by fixed numeric IDs. The database was rebuilt
with `php artisan migrate:fresh`, and before seeding, the lookup tables were
set to start at unusual IDs (for example `statuses` at 101, `types` at 205,
`roles` at 311, and `languages` at 9901). The migration that adds the
**Auto-checked** status then took ID 1, so the status order also differed from
a normal installation. After seeding and creating the administrator, a
reference was created and found with **Search**. It was saved with the status
**Checked** (ID 101), a valid type, and the author role, so the workflow did
not depend on the default IDs.

HTTPS was not part of these tests.

## Known issues

These issues affect SQLite installations and have been reported to the
maintainers:

- Signing in fails if the email address is typed with capital letters. Type it
  in lower case.
- Importing a record that has a source library can fail with an SQL error
  (`like binary`).
