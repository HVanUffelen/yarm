# Removing YARM

This guide removes YARM. Choose what you want to remove:

| You want to | Follow |
| --- | --- |
| Remove the whole installation: application, database, and web-server or Docker setup | [A. Remove the whole installation](#a-remove-the-whole-installation) |
| Keep the Laravel application, but remove YARM from it | [B. Remove YARM from a Laravel application](#b-remove-yarm-from-a-laravel-application) |

**Everything in this guide deletes data permanently.** References, names,
groups, users, and uploaded files cannot be recovered without a backup.

## Before you start: make a backup

Make a backup first, even if you are sure you won't need it, and keep it for
a while. On an Ubuntu installation with MySQL:

```bash
cd /var/www/yarm
mkdir -p ~/yarm-backups
sudo mysqldump --single-transaction yarm > ~/yarm-backups/yarm-db-before-removal.sql
tar -czf ~/yarm-backups/yarm-app-before-removal.tar.gz -C /var/www yarm
ls -lh ~/yarm-backups
```

The second file contains the whole application folder, including `.env`, the
SQLite database if you use one, and the uploaded files in `storage/app`. For
Docker, use the commands in the Docker guide's [Backups](docker.md#backups)
section, and archive the whole `app` folder. Store backups privately, because
they contain passwords and personal data.

## A. Remove the whole installation

### Ubuntu

This removes the installation from the [Ubuntu guide](ubuntu.md): the
application folder `/var/www/yarm`, its MySQL database and user, and its Nginx
site. PHP, Nginx, and MySQL stay installed, because other applications may use
them.

1. Stop the queue worker, if you set one up as a systemd service. Use the
   service name you chose, for example:

   ```bash
   sudo systemctl disable --now yarm-catalog-a-queue
   sudo rm /etc/systemd/system/yarm-catalog-a-queue.service
   sudo systemctl daemon-reload
   ```

2. Remove the Nginx site and turn Nginx's default site back on:

   ```bash
   sudo rm /etc/nginx/sites-enabled/yarm /etc/nginx/sites-available/yarm
   sudo ln -s /etc/nginx/sites-available/default /etc/nginx/sites-enabled/default
   sudo nginx -t
   sudo systemctl reload nginx
   ```

3. With MySQL, delete the database and its user. **This deletes all YARM
   data.**

   ```bash
   sudo mysql -e "DROP DATABASE yarm; DROP USER 'yarm'@'localhost';"
   ```

4. Delete the application folder. With SQLite, this also deletes the
   database.

   ```bash
   sudo rm -rf /var/www/yarm
   ```

Check that nothing is left:

```bash
ls /var/www
sudo mysql -e "SHOW DATABASES LIKE 'yarm'; SELECT user FROM mysql.user WHERE user = 'yarm';"
ls /etc/nginx/sites-enabled
```

`/var/www` must no longer contain `yarm`, both MySQL queries must return
nothing, and `sites-enabled` must only contain `default`.

### Docker

This removes the installation from the [Docker guide](docker.md): its
containers, its database volume, its PHP image, and the project folder.

```bash
cd ~/yarm-docker
docker compose --profile worker down -v
docker image rm yarm-php:8.4
cd ~ && rm -rf ~/yarm-docker
```

`down -v` **deletes the database volume**. Check that nothing is left:

```bash
docker ps -a --filter name=yarm
docker volume ls --filter name=yarm
docker image ls yarm-php
```

All three must show only their header line. The shared images `mysql:8.4`,
`nginx:stable`, `php:8.4-fpm`, and `composer:2` stay, because other projects
may use them. Remove them with `docker image rm` if you don't need them.

### Windows (WSL2)

The [Windows guide](windows.md) keeps everything in one folder in Ubuntu,
including the SQLite database. Stop `php artisan serve` with **Ctrl+C**, then:

```bash
rm -rf ~/yarm-app
```

If you installed the Ubuntu distribution only for YARM, you can remove it
completely from PowerShell with `wsl --unregister <name>`, using the name that
`wsl -l -v` shows. **This deletes everything inside that distribution**, not
only YARM, so check the name carefully.

## B. Remove YARM from a Laravel application

Use this when the Laravel application should keep running without YARM, for
example because it also contains other code. It removes YARM's database
tables, the files `yarm:install` published, the changes it made to the
application, and the Composer package. Laravel's own tables, such as `users`,
`sessions`, `cache`, and `jobs`, stay.

If the application is in Git and you committed before installing YARM, you can
undo the installation's file changes with Git instead of steps 3 and 4. You
still need steps 1, 2, and 5.

Run all commands in the application folder as the deploy user. With Docker,
run the `php artisan` and `composer` commands through
`docker compose exec php`, and the file commands in the `app` folder.

**Optional YARM packages must be removed first.** They depend on YARM Core, so
Composer refuses to remove Core while they are installed. List them:

```bash
composer show 'yarm/*'
```

If the list contains more than `yarm/yarm`, remove each optional package
before you start: follow the package's README for its own tables, published
files, and settings, then run `composer remove yarm/<package>`. Continue with
Core only when `yarm/yarm` is the last YARM package left.

1. Stop the queue worker, so no job uses YARM's tables during the removal.

2. Delete YARM's database tables by rolling back only YARM's migrations:

   ```bash
   php artisan migrate:reset --force $(for f in vendor/yarm/yarm/src/database/migrations/20*.php; do printf -- "--path=database/migrations/%s " "$(basename "$f")"; done)
   ```

   This rolls back YARM's migrations in reverse order, and removes the
   `enabled` column that YARM added to the `users` table. Laravel's own
   migrations are reported as `Migration not found` and are left alone. That
   is expected. **All YARM data is deleted in this step.**

3. Undo the changes `yarm:install` made to the application:

   - In `bootstrap/providers.php`, delete the line
     `App\Providers\YarmHostAppServiceProvider::class,`.
   - In `app/Models/User.php`, delete the lines
     `use Laravel\Sanctum\HasApiTokens;` and
     `use Yarm\Yarm\Traits\Users4Yarm;`, and remove `HasApiTokens` and
     `Users4Yarm` from the `use ...;` line inside the class. Keep
     `HasApiTokens` if your application uses Laravel Sanctum for its own
     purposes.
   - `app/Http/Controllers/Controller.php` was changed to extend Laravel's
     base controller. You can leave it as it is.

4. Delete the files that `yarm:install` published, in three parts: make a
   list, review it, then delete what is on the list.

   **a. Make the list.** These commands write the application's files that
   have the same path as a file in the YARM package to
   `yarm-files-to-delete.txt`. They don't delete anything, and they leave out
   Laravel's own `resources/js/app.js` and
   `database/seeders/DatabaseSeeder.php`:

   ```bash
   V=vendor/yarm/yarm/src
   list() { (cd "$V/$1" && find . -type f) | sed "s#^\./#$2/#"; }
   {
     list public public
     list resources/sass resources/sass
     list lang lang
     list Includes app/Includes
     list resources/js resources/js | grep -vx 'resources/js/app.js'
     list database/seeders database/seeders | grep -vx 'database/seeders/DatabaseSeeder.php'
     for f in $V/database/migrations/20*.php; do echo "database/migrations/$(basename "$f")"; done
     printf '%s\n' config/yarm.php config/yarm-import.php app/Providers/YarmHostAppServiceProvider.php yarm-queue.service.example
   } | while read -r f; do [ -e "$f" ] && echo "$f"; done > yarm-files-to-delete.txt
   wc -l yarm-files-to-delete.txt
   ```

   **b. Review the list.** A matching path doesn't prove that a file is safe
   to delete: your application may contain its own file with the same name,
   or a YARM file you changed. Read through the list, for example with
   `less yarm-files-to-delete.txt`, and remove every line whose file belongs
   to your application or contains changes you want to keep. If the
   application is in Git, `git log --oneline -- <file>` shows whether a file
   existed before YARM was installed or was changed afterwards.

   **c. Delete the reviewed files:**

   ```bash
   xargs -d '\n' rm -f < yarm-files-to-delete.txt
   find public resources lang app/Includes -type d -empty -delete
   rm yarm-files-to-delete.txt
   ```

5. Remove the package and clear the caches:

   ```bash
   composer remove yarm/yarm
   php artisan optimize:clear
   php artisan about
   ```

   `composer remove` also removes packages that only YARM needed. It can print
   `There was an error dispatching or handling the [...:pre_uninstall] event.
   Continuing with package removal...` for several packages. That is
   harmless: the removal completes. `php artisan about` must run without
   errors.

What stays, and what you may still want to do:

- **Uploaded files** stay in `storage/app/YARMDBUploads` (or the folder set in
  `YARM_UPLOADS_ROOT`). Delete the folder when you no longer need the files.
- **`YARM_*` settings** stay in `.env`. They have no effect anymore; delete
  them.
- **The start page** shows "404 Not Found", because the YARM installation
  removed Laravel's default route. Add your own route in `routes/web.php`.

## Tested setup

On 6 October 2026:

- **B** was tested twice on the Docker installation from the
  [Docker guide](docker.md) (Windows 11, Docker Desktop, YARM `v0.8.12`, MySQL
  8.4). All YARM tables and the `users.enabled` column were removed, Laravel's
  tables and the users were kept, `composer remove` removed YARM and 11
  dependencies, and `php artisan about` ran without errors. The second test
  used the list-and-review steps above: the list contained 193 files, the
  review confirmed that Laravel's own `public/favicon.ico`, `public/index.php`,
  `resources/js/app.js`, and `database/seeders/DatabaseSeeder.php` were not on
  it, and afterwards only Laravel's files remained in `public`,
  `resources/js`, and `database/seeders`. No optional packages were installed,
  so removing them was not tested.
- **A, Docker** was tested on a Linux server with Docker Engine. Afterwards, no
  containers, volumes, or images of the project were left.
- **A, Ubuntu** was tested on the server from the [Ubuntu guide](ubuntu.md)
  (Ubuntu 24.04.4 LTS, Nginx, MySQL 8.4.11, YARM `v0.8.12`), after the backup
  commands above. There was no queue worker service, so step 1 was skipped.
  Afterwards, `/var/www` only contained Nginx's `html` folder, the MySQL
  database and user were gone, only Nginx's `default` site was enabled, and
  the server showed Nginx's welcome page.

Not tested: A for Windows, removing a systemd queue worker service, and B on
an Ubuntu installation.
