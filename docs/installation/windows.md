# Installing YARM on Windows

This guide installs YARM Core on Windows through **WSL2** (Windows Subsystem
for Linux), which is the primary Windows path. YARM then runs in Ubuntu inside
WSL2, and you use it from your normal Windows browser. Running YARM directly
on Windows is possible but [experimental](#native-windows-experimental).

For the full list of requirements, see [Requirements](../requirements.md).
For the general installation steps and the production checklist, see
[Installation](../INSTALLATION.md).

## Before you start

You need:

- Windows 10 version 2004 or newer, or Windows 11
- administrator rights on Windows, to install WSL2
- about 3 GB of free disk space

This guide uses **Ubuntu 24.04 LTS** in WSL2, **PHP 8.4**, and **SQLite**.

## 1. Install WSL2 and Ubuntu

Open **PowerShell as administrator** and run:

```powershell
wsl --install -d Ubuntu-24.04
```

Restart Windows if you are asked to. Ubuntu then starts and asks you to create
a Linux username and password. Remember the password: `sudo` asks for it.

Check that Ubuntu runs on WSL version 2:

```powershell
wsl -l -v
```

The `VERSION` column for `Ubuntu-24.04` must show `2`.

All further commands in this guide run **inside Ubuntu**. Open it from the
Start menu, or run `wsl -d Ubuntu-24.04` in PowerShell.

When Ubuntu is started from PowerShell, it opens in the current Windows folder,
for example `/mnt/c/WINDOWS/system32`. Always change to your Linux home folder
first:

```bash
cd ~
```

## 2. Windows and WSL paths

Keep YARM in Ubuntu's own file system, for example in your Linux home folder
(`~`). Don't install it under `/mnt/c/...`, which is your Windows `C:` drive:
it is much slower, and in testing it led to incomplete Composer installs.

| Location | From Ubuntu | From Windows |
| --- | --- | --- |
| Your Linux home folder | `~` or `/home/<linux-user>` | `\\wsl.localhost\Ubuntu-24.04\home\<linux-user>` |
| Your Windows `C:` drive | `/mnt/c` | `C:\` |

You can open the Linux home folder in Windows Explorer by typing the
`\\wsl.localhost\...` path into the address bar.

## 3. Install the required tools

Ubuntu 24.04 ships PHP 8.3, but YARM needs PHP 8.4. Install PHP 8.4 from
[packages.sury.org](https://deb.sury.org/), the package source of Ondřej Surý,
the Debian maintainer of PHP. The third command runs his script, which adds the
package source and its signing key:

```bash
sudo apt update
sudo apt install -y ca-certificates curl
curl -sSL https://packages.sury.org/php/README.txt | bash
sudo apt install -y php8.4-cli php8.4-xml php8.4-intl php8.4-zip php8.4-gd \
    php8.4-mbstring php8.4-curl php8.4-sqlite3 unzip git
```

`php8.4-xml` provides the DOM, LibXML, SimpleXML, and XSL extensions. For a
MySQL database, also install `php8.4-mysql`.

If PHP in this Ubuntu came from the older `ppa:ondrej/php` package source,
switch to packages.sury.org as described in the
[Ubuntu guide](ubuntu.md#1-install-the-system-packages).

Check the version:

```bash
php -v
```

It must show `PHP 8.4`.

Install Composer with its official installer:

```bash
curl -sS https://getcomposer.org/installer -o composer-setup.php
php composer-setup.php
sudo mv composer.phar /usr/local/bin/composer
rm composer-setup.php
composer --version
```

The `composer` package from Ubuntu's own sources also works, but its older
version prints many deprecation notices on PHP 8.4.

## 4. Create a Laravel application

```bash
cd ~
composer create-project laravel/laravel:^12 yarm-app
cd ~/yarm-app
```

A new Laravel application uses SQLite and creates its database file
automatically. Set the address you will open in the browser:

```bash
sed -i 's#^APP_URL=.*#APP_URL=http://127.0.0.1:8000#' .env
```

Check that Laravel uses SQLite:

```bash
php artisan config:show database
```

The `default` value must be `sqlite`.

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

## 6. Create the database and an administrator

```bash
php artisan migrate
php artisan db:seed --class='Database\Seeders\YarmDatabaseSeeder'
php artisan yarm:create-admin
```

`yarm:create-admin` asks for a name, an email address, and a password with at
least 12 characters, including uppercase and lowercase letters, a number, and
a symbol.

## 7. Start YARM

```bash
php artisan serve
```

Leave this window open while you use YARM. Open
**http://127.0.0.1:8000** in your Windows browser.

To stop YARM, press **Ctrl+C** in the Ubuntu window.

## 8. Verify the installation

1. Sign in with the administrator account.
2. Choose **Add**, create a reference with a title, a year, and an author, and
   save it. Type the author as `Last name, First name`, for example
   `Doe, Jane`.
3. Use **Search** to find the reference by its title.

If all three steps work, the installation is complete.

## VIAF lookups (optional)

VIAF lookups add authority data, such as VIAF identifiers, to people. YARM
then needs cron, which runs Laravel's scheduler every minute.
[VIAF lookups](../INSTALLATION.md#viaf-lookups-optional) explains what changes.

Ubuntu 24.04 in WSL2 starts cron by default. Check it:

```bash
systemctl is-active cron
```

It must show `active`. Then enable VIAF lookups in the application folder:

```bash
cd ~/yarm-app
php artisan yarm:configure-viaf on
crontab -l
php artisan schedule:list
```

`crontab -l` must show a line with `artisan schedule:run` for `yarm-app`, and
`schedule:list` must show `yarm:retry-viaf`. Cron only runs while Ubuntu runs,
so pending retries wait until you start it again. To switch VIAF lookups off,
run `php artisan yarm:configure-viaf off`.

## Common problems

**The page doesn't open in the browser.** Check that `php artisan serve` is
still running. WSL2 forwards `127.0.0.1` from Windows to Ubuntu by default. If
it doesn't on your system, start YARM with `php artisan serve --host=0.0.0.0`
and open the address shown by `hostname -I` in Ubuntu, followed by `:8000`.

**Port 8000 is already in use.** Start YARM on another port, for example
`php artisan serve --port=8080`, and change `APP_URL` in `.env` to match.

**Permission errors in `storage` or `bootstrap/cache`.** These folders must be
writable by your Linux user. Files created inside Ubuntu already are. If you
copied the application from Windows, fix the ownership with
`sudo chown -R $USER:$USER ~/yarm-app`.

**Line-ending errors, for example in shell scripts.** Windows tools can convert
line endings to Windows style (CRLF). Clone and edit repositories inside
Ubuntu, or set `git config --global core.autocrlf input` in the Git you use on
Windows.

**Composer is slow or files are missing in `vendor`.** Make sure the
application is in the Linux file system (`~`), not under `/mnt/c`.

## Issues found during testing

The first tests in [Tested setup](#tested-setup) used YARM `v0.8.11`. Two
SQLite problems were found with that version. Both were reported to the
maintainers and are fixed in `v0.8.12`:

- Signing in failed if the email address was typed with capital letters. Email
  addresses are now normalized, so the case no longer matters.
- Importing a record with a source library could fail with an SQL error
  (`like binary`). The import duplicate check now works on SQLite and MySQL.

If you install `v0.8.11` or older with SQLite, type the email address in lower
case when you sign in. Later tests of this guide used `v0.8.34` and, on native
Windows, `v0.8.49`.

## Tested setup

This guide was followed step by step on 2 October 2026, in a newly installed
WSL2 distribution:

| Item | Version |
| --- | --- |
| Windows | Windows 11 (build 26200), WSL 2.7.8 |
| Ubuntu | Ubuntu 24.04 LTS, newly installed with `wsl --install -d Ubuntu-24.04` |
| PHP | 8.4.26 |
| Composer | 2.10.3 (official installer) |
| Laravel | 12.69.3 |
| YARM | Release `v0.8.11`, installed from a local copy of its Git repository |
| Database | SQLite |

Every step worked as written, through sign-in, creating a reference, and
finding it with **Search**. MySQL, a production web server, and background
imports were not part of this test.

**VIAF lookups (28 October 2026).** In the same WSL2 distribution, where
systemd and cron were active, steps 4 and 5 were run again in a new folder
with YARM `v0.8.34` and `yarm:install --viaf=on`. It saved
`YARM_VIAF_ENABLED=true`, added one `schedule:run` line to the user's crontab,
and `schedule:list` showed `yarm:retry-viaf`. Within a minute, cron had run it
and the budget files existed. `yarm:configure-viaf off` switched it off again.

**PHP from packages.sury.org (7 December 2026).** Steps 3–8 were followed in a
new WSL2 distribution made from the official Ubuntu 24.04 WSL image (Windows 11
build 26300, WSL 2.7.8), as a user with `sudo`: PHP 8.4.28 from
packages.sury.org, Composer 2.11.3, YARM `v0.8.68` from GitHub, and SQLite. The
administrator could sign in, save a reference, and find it with **Search**, and
the login page opened from Windows at `http://127.0.0.1:8000`. In step 5, the
repository setting had `"no-api": true`: without it, Composer reads every
release through the GitHub API and stops at GitHub's limit for requests
without a login.

## Native Windows (experimental)

YARM can also run directly on Windows, without WSL2. This was tested and
works, but it needs more manual setup and is not tested regularly, so it is
**experimental**. Use WSL2 unless you have a reason not to.

Background imports and VIAF lookups need processes that keep running in the
background. Windows has no systemd and no cron for this, so you set them up
with Windows Task Scheduler, as described in
[Background imports and the scheduler](#background-imports-and-the-scheduler).
A production web server on Windows and MySQL were not tested.

### Install PHP and Composer

1. Download PHP 8.4, **VS17 x64 Non Thread Safe**, as a zip file from
   [windows.php.net](https://windows.php.net/download/).
2. Extract it to `C:\php84`, so that `C:\php84\php.exe` exists.
3. In `C:\php84`, copy `php.ini-development` and name the copy `php.ini`.
4. Open `php.ini` in a text editor. Remove the `;` at the start of the
   `extension_dir = "ext"` line and of these lines:

   ```ini
   extension=curl
   extension=fileinfo
   extension=gd
   extension=intl
   extension=mbstring
   extension=openssl
   extension=pdo_sqlite
   extension=sqlite3
   extension=xsl
   extension=zip
   ```

   DOM, LibXML, and SimpleXML are built in.
5. Add `C:\php84` to your `PATH`, then open a new PowerShell window and check:

   ```powershell
   php -v
   php -m
   ```

   `php -v` must show PHP 8.4, and `php -m` must list the extensions above.
6. Install Composer into the same folder with its official installer:

   ```powershell
   cd C:\php84
   php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
   php composer-setup.php --install-dir=C:\php84 --filename=composer.phar
   del composer-setup.php
   php C:\php84\composer.phar --version
   ```

   Then run Composer as `php C:\php84\composer.phar` wherever this guide says
   `composer`. The Windows installer from
   [getcomposer.org](https://getcomposer.org/download/) is an alternative that
   provides a `composer` command, but it was not part of the test.

### Install YARM

In PowerShell, follow steps 4 to 8 of the WSL2 procedure in a Windows folder,
for example `C:\yarm\yarm-app`, with these differences:

- `sed` is not available. Set `APP_URL` in `.env` with a text editor, and
  remove Laravel's default `Route::get('/', ...)` block from `routes\web.php`
  by hand.
- Use Windows paths with forward slashes for the YARM repository, for example
  `composer config repositories.yarm vcs C:/yarm/yarmvl12`.
- Windows has no cron. For VIAF lookups, enable them with
  `php artisan yarm:configure-viaf on --scheduler=external`, then set up the
  scheduler task described in
  [Background imports and the scheduler](#background-imports-and-the-scheduler).
- On Windows, `yarm:install` and `yarm:configure-viaf` point to
  `yarm-windows-tasks.ps1` instead of cron and systemd. Older YARM versions
  print a cron line and mention a systemd template; both are for Linux, so use
  the tasks below instead.

### Background imports and the scheduler

Windows has no systemd and no cron. Without them, the queue worker and
Laravel's scheduler only run while a PowerShell window with
`php artisan queue:work` or `php artisan schedule:work` stays open. Windows
Task Scheduler can run both in the background instead, without an open window
and also while nobody is signed in:

| Task | Needed for | What it runs |
| --- | --- | --- |
| Queue worker | Background imports | `php artisan queue:work --tries=1 --timeout=0`, kept running |
| Scheduler | VIAF lookups | `php artisan schedule:run`, every minute |

Set up only the tasks you need. For background imports, first switch them on
in `.env`:

```env
QUEUE_CONNECTION=database
YARM_BACKGROUND_IMPORTS=true
```

Then run `php artisan config:clear` in the application folder.

#### With the script

`yarm:install` puts the script `yarm-windows-tasks.ps1` into the application
folder. Open **PowerShell as administrator** and run it there:

```powershell
cd C:\yarm\yarm-app
powershell -ExecutionPolicy Bypass -File .\yarm-windows-tasks.ps1 -Php C:\php84\php.exe
```

`-ExecutionPolicy Bypass` only applies to this one run; Windows 10 and 11
don't run local scripts by default. Without `-Php`, the script uses the `php.exe` in your
`PATH`.

Running it again replaces the tasks without interrupting an import: the script
switches the worker task off, asks the worker to stop after its current job
(`php artisan queue:restart`), waits until it has stopped, and only then
replaces the task. If the job is still running after 30 minutes, the script
stops with a message and leaves the task as it was.

The task names contain the name of the application folder, for example
`YARM queue worker (yarm-app)`. If a task with that name already exists for
another application folder, the script changes nothing and asks you to choose
another name with `-Name`.

| Option | Purpose |
| --- | --- |
| `-Tasks Worker` or `-Tasks Scheduler` | Creates only one of the two tasks. The default is both |
| `-Php` | Path to `php.exe` |
| `-AppPath` | Application folder. The default is the script's folder |
| `-Name` | Added to the task names. The default is the folder name, for example `yarm-app` |
| `-User` | Windows account that runs the tasks. The default is the current user |
| `-WaitMinutes` | How long to wait for a running job. The default is 30 |
| `-Force` | Stops running tasks immediately instead of waiting. This interrupts a running import |
| `-Remove` | Stops and removes the tasks, waiting for a running job in the same way |

The script warns if `YARM_BACKGROUND_IMPORTS=true` is missing. If
`yarm-windows-tasks.ps1` isn't in your application folder, your YARM version
doesn't include it yet: set up the tasks by hand.

#### By hand

1. Open **PowerShell as administrator** and set the paths of your
   installation:

   ```powershell
   $php = 'C:\php84\php.exe'
   $app = 'C:\yarm\yarm-app'
   ```

   The tasks run as the Windows user who opens this window. If you open it
   with a different administrator account, replace
   `"$env:USERDOMAIN\$env:USERNAME"` below with the account that owns the
   application folder.
2. Create the queue worker task:

   ```powershell
   $action = New-ScheduledTaskAction -Execute $php -Argument 'artisan queue:work --tries=1 --timeout=0' -WorkingDirectory $app
   $atStartup = New-ScheduledTaskTrigger -AtStartup
   $everyMinute = New-ScheduledTaskTrigger -Once -At (Get-Date) -RepetitionInterval (New-TimeSpan -Minutes 1)
   $settings = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan) -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable
   $principal = New-ScheduledTaskPrincipal -UserId "$env:USERDOMAIN\$env:USERNAME" -LogonType S4U
   Register-ScheduledTask -TaskName 'YARM queue worker (yarm-app)' -Action $action -Trigger $atStartup,$everyMinute -Settings $settings -Principal $principal
   Start-ScheduledTask -TaskName 'YARM queue worker (yarm-app)'
   ```

   | Setting | Purpose |
   | --- | --- |
   | `-AtStartup` | Starts the worker when Windows starts |
   | Every minute with `IgnoreNew` | Starts the worker again within a minute if it stopped; does nothing while it runs |
   | `-ExecutionTimeLimit (New-TimeSpan)` | No time limit. Without it, Windows stops the task after three days |
   | `-LogonType S4U` | Runs without an open window and while nobody is signed in, without storing a password |

3. For VIAF lookups, create the scheduler task in the same window:

   ```powershell
   $action = New-ScheduledTaskAction -Execute $php -Argument 'artisan schedule:run' -WorkingDirectory $app
   $everyMinute = New-ScheduledTaskTrigger -Once -At (Get-Date) -RepetitionInterval (New-TimeSpan -Minutes 1)
   $settings = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 30) -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable
   $principal = New-ScheduledTaskPrincipal -UserId "$env:USERDOMAIN\$env:USERNAME" -LogonType S4U
   Register-ScheduledTask -TaskName 'YARM scheduler (yarm-app)' -Action $action -Trigger $everyMinute -Settings $settings -Principal $principal
   ```

   `schedule:run` runs the tasks that are due and ends, so the task has a
   30-minute limit instead of none.

#### Check the tasks

```powershell
Get-ScheduledTask -TaskName 'YARM queue worker (yarm-app)' | Select-Object TaskName, State
Get-ScheduledTaskInfo -TaskName 'YARM scheduler (yarm-app)' | Select-Object LastRunTime, LastTaskResult
```

The worker must show `Running`. For the scheduler, `LastRunTime` must move
forward every minute and `LastTaskResult` must be `0`. Then start an import
with **Process import in background** ticked: it must reach `completed`
without an open window.

The worker task's `LastTaskResult` often shows `2147946720` (`0x800710E0`).
This is normal: the every-minute trigger found the worker already running and
didn't start a second one. The worker runs in a background session: in a
normal PowerShell window, tools such as `Get-Process` don't show its command
line, and after a restart of Windows not even in an administrator window.
Check the task's `State` instead.

**After an update**, run `php artisan queue:restart` as usual. The worker
stops, and the task starts it again with the new code within a minute.

**Several applications on one computer** need their own tasks: the script names
them after each application folder, or after `-Name`; by hand, change the task
names, for example to `YARM queue worker (catalog-a)`. Give each application
its own `DB_QUEUE` (see the [queue worker guide](../../README_QUEUE_WORKER.md)).

**While the computer sleeps or is switched off**, nothing runs, and background
imports wait in the queue.

To remove the tasks, run in PowerShell as administrator, in the application
folder:

```powershell
powershell -ExecutionPolicy Bypass -File .\yarm-windows-tasks.ps1 -Remove
```

or, without the script, first switch the worker task off and let the worker
finish its current job:

```powershell
cd C:\yarm\yarm-app
Disable-ScheduledTask -TaskName 'YARM queue worker (yarm-app)'
C:\php84\php.exe artisan queue:restart
$scheduler = New-Object -ComObject Schedule.Service; $scheduler.Connect()
$scheduler.GetFolder('\').GetTask('YARM queue worker (yarm-app)').GetInstances(0).Count
```

Repeat the last line until it shows `0`: the worker has then finished its job
and stopped. Then remove both tasks:

```powershell
Unregister-ScheduledTask -TaskName 'YARM queue worker (yarm-app)' -Confirm:$false
Unregister-ScheduledTask -TaskName 'YARM scheduler (yarm-app)' -Confirm:$false
```

`Stop-ScheduledTask` stops the worker immediately instead, which interrupts a
running import.

### Tested setup on native Windows

On 2 October 2026, YARM release `v0.8.11` was installed on Windows 11
(build 26200) with PHP 8.4.26 (VS17 x64 Non Thread Safe), Composer 2.10.3,
Laravel 12.69.3, and SQLite. Migrations, complete seeding, administrator
creation, `php artisan serve`, sign-in, creating a reference, and finding it
with **Search** all worked.

**Background imports and the scheduler (18 November 2026).** The same
installation was updated to YARM `v0.8.49` with the
[update guide](update.md), and `YARM_BACKGROUND_IMPORTS=true` was added to
`.env`. VIAF lookups were on, so `schedule:list` showed `yarm:retry-viaf`.
Without a worker, a background import of a RIS file with two records stayed
`queued`. After the two tasks above were created:

- the worker task picked up the waiting import, which reached `completed` with
  both records imported;
- after the worker process was stopped with `Stop-Process`, the task started a
  new one within a minute;
- the scheduler task ran every minute with result `0`, and `yarm:retry-viaf`
  updated its files in `storage/app/yarm/viaf` within a second of each run;
- after Windows was restarted, with nobody starting anything, both tasks ran
  again, and a new background import reached `completed`.

On 19 November 2026, the tasks were removed with `Stop-ScheduledTask` and
`Unregister-ScheduledTask`, which also stopped the worker, and then created
again exactly as described, with
`$php` and `$app`. The worker showed `Running` and the scheduler result was
`0`. After `php artisan queue:restart`, the task started a new worker within a
minute. `php artisan yarm:configure-viaf on --scheduler=external` saved
`YARM_VIAF_ENABLED=true` without touching cron, and `schedule:list` showed
`yarm:retry-viaf`.

**The script (19 November 2026).** With the `yarm-windows-tasks.ps1` changes
applied to the same installation, `yarm:install` published the script and
showed the Windows hints instead of the cron line and the systemd template.
Without `-Php` and with no PHP in `PATH`, the script stopped with a message and
changed nothing. With `-Php`, it replaced the existing tasks, leaving exactly
one worker; `-Tasks Worker` and `-Tasks Scheduler` each created only their
task, and `-Remove` removed both and stopped the worker. A background import
reached `completed` with the worker it created. `yarm:configure-viaf on`
without `--scheduler=external` stopped with the Windows message, and with it,
the result showed the script command instead of a cron line.

**Graceful replacement and task names (20 November 2026).** A test job that
worked for 90 seconds was queued, and the script was run while the worker
processed it. The script sent `queue:restart`, waited about 80 seconds until
the job had finished, and only then replaced the task; the job ran its full
90 seconds and no job failed. With a 150-second job and `-WaitMinutes 1`, the
script stopped after a minute with its message, the task stayed active, and
the job finished. For a second application folder that was also named
`yarm-app`, creating and removing tasks stopped with the collision message and
left the existing tasks unchanged; with `-Name other-app`, the script created
a separate task next to them and removed only that one. The manual removal
was tested with a 60-second job: after `Disable-ScheduledTask` and
`queue:restart`, the job ran its full time and the worker then stopped.
