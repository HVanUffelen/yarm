# Validating the installation guides

The installation guides only stay correct if they are tried again after
changes to YARM. This page describes how they are checked: automated checks
that install YARM from scratch by following the [Ubuntu guide](ubuntu.md) and
the [Docker guide](docker.md), and a manual checklist for the platforms that
can't be automated.

Run the checks before a release (see [Releasing](../RELEASING.md)), and after
changes to installation commands, migrations, seeders, `yarm:install`,
`yarm:create-admin`, or the guides themselves.

## What is checked

| Check | How |
| --- | --- |
| The guide's commands | The guide's commands run in order on a fresh system. Ubuntu: system packages, Composer, the Laravel application, `composer require yarm/yarm`, `yarm:install`, migrations, the seeder, `yarm:create-admin`, file permissions, and Nginx. Docker: the project files, the image build, the Laravel application, the containers, YARM, the database, the administrator, and background imports. Where a step needs a person, the check does the same without one (see [below](#where-the-checks-differ-from-the-guides)) |
| Reference data | Before seeding, the reference-data tables are set to start at unusual IDs (statuses at 101, types at 205, languages at 9901, and so on). After seeding, the check confirms the shift (for example, **Checked** has an ID of at least 101), and every name, code, and slug must resolve to its own row. Only the language codes `dut` and `pap` may be shared by several rows |
| Insertion order | A second row with the code `dut` is added before seeding, so it gets a lower ID than **Dutch**, and a second row with the code `pap` after seeding, so it gets a higher ID than **Papiamento**. Both codes must still resolve to **Dutch** and **Papiamento** |
| Seeding twice | Running the seeder a second time must not change any row count |
| The web application | `/` and `/login` load, with the CSS and JavaScript files of the installation; a visitor doesn't see the record list; the administrator logs in, opens `/yarm/showSelected/all`, saves a record through the **Add data** form, and finds it with the search |
| Caches and permissions | Ubuntu: the guide runs Artisan as the deploy user, but deployments run as root have broken installations before. The check simulates one: `php artisan optimize` and a file-cache write as root, then the same cache entry written as `www-data`, and the web application must still work. Docker: the containers run Artisan as `www-data`, so the check builds the caches as that user. In both, the cache, session, view, log, and `bootstrap/cache` directories must exist and be writable by the web server's user |

The checks never use an existing database or installation. The Ubuntu check
runs in throwaway containers with a new SQLite file or a new MySQL 8.4 server;
the Docker check uses a new Compose project. Both remove everything at the end.

Before migrations, ID shifting, and seeding, the checks also confirm that the
database is new, and stop otherwise: a MySQL database must not contain any
tables, and a SQLite database must be the file of the new application and must
not contain YARM tables. The Ubuntu check also stops at the start if
`/var/www/yarm` or the Nginx site `yarm` already exists, or if `DB_CONNECTION`,
`DB_DATABASE`, `DB_USERNAME`, `DB_URL`, or `DB_SOCKET` are set in the
environment, because Laravel would use them instead of the settings the check
makes.

## Run the checks

You need Docker with Compose, `bash`, `curl`, `git`, and internet access. Run
the commands from the root of a YARM Core clone that has its release tags
(`git fetch --tags`).

The Ubuntu guide, once with each database:

```bash
bash scripts/validate-install/run-ubuntu-docker.sh sqlite
bash scripts/validate-install/run-ubuntu-docker.sh mysql
```

The Docker guide:

```bash
bash scripts/validate-install/docker-guide.sh
```

The Docker check uses its own Compose project name, image name, port (18080),
and volume, so an existing YARM Docker installation on the same computer is
not affected. Set `VALIDATE_PORT` if port 18080 is taken, or to run two Docker
checks at the same time.

By default, the checks install the YARM files of the clone as they are,
including uncommitted changes, so they also cover changes that are not released
yet. To check a release as the guides install it, through a Composer `vcs`
repository, set its version:

```bash
YARM_VERSION=0.8.22 bash scripts/validate-install/run-ubuntu-docker.sh mysql
YARM_VERSION=0.8.22 bash scripts/validate-install/docker-guide.sh
```

Each check takes two to three minutes. The first Docker check on a computer
takes a few minutes longer, because it builds the PHP image. Each check ends
with a report like this, which is also saved with the log of every step in a
result folder named at the end:

```text
YARM installation validation
Guide:       docs/installation/ubuntu.md
Date:        2026-10-16 08:00 UTC
Platform:    Ubuntu 24.04.4 LTS (x86_64)
PHP:         8.4.26
Composer:    2.10.3
Nginx:       1.24.0 (Ubuntu)
Laravel:     12.70.0
YARM Core:   0.8.22
Database:    mysql 8.4.11
Source:      files in /yarm-src (Composer path repository)

OK        81s  1. Install the system packages
OK         2s  2. Install Composer
...
OK         1s  HTTP smoke test after the root-run commands

Result:      PASSED
```

`YARM Core` shows the version that Composer installed. When the check installs
the files of the clone, that is the last release tag before them, even if they
contain later commits.

When a step fails, the check stops there, prints the last lines of that step's
log, and the report ends with `Result: FAILED at step: ...`. The exit code is
`0` when every step passed and `1` otherwise.

Set `KEEP=1` to keep the containers after the check, for example to look at a
failed installation. The check prints how to remove them afterwards.

### Where the checks differ from the guides

| Guide | Check |
| --- | --- |
| Ubuntu, step 3, option B: install MySQL with `mysql-apt-config` and create the database with `sudo mysql` | A separate MySQL 8.4 container; the database and user are created with the guide's SQL statements, for the user `'yarm'@'%'` instead of `'yarm'@'localhost'` |
| Ubuntu, step 4: edit `.env` with `nano` | The same `DB_` lines are set with `sed` |
| Ubuntu, step 9: edit the Nginx site with `nano`; `systemctl reload nginx`; `ufw allow 'Nginx HTTP'` | The same file written with `tee`. In a container without systemd, `service php8.4-fpm start` and `service nginx start`. The firewall step is left out: the check connects from the same system |
| Ubuntu: `apt install` | With `DEBIAN_FRONTEND=noninteractive`, so no question stops the installation |
| Ubuntu: Artisan runs as the deploy user | Additionally, a deployment run as root is simulated (see [What is checked](#what-is-checked)) |
| Docker, step 1: create the files | The four files are copied from the guide's code blocks |
| Docker: project name `yarm`, image `yarm-php:8.4`, port 8080 | A project name, image name, and port of its own |
| Docker, step 4: `ls -la app` | Left out; it only shows the files |
| Docker, step 9: `docker compose logs queue` | A test job is put on the queue, and the worker must run it within 60 seconds. No import is started |
| Both: `composer config repositories.yarm vcs <repository-url>` | The YARM clone, as a Composer `path` repository, or as a `vcs` repository when `YARM_VERSION` is set (on Ubuntu, a mirror of the clone made by the deploy user). For Docker, the clone is added to the `php` container with an extra Compose file |
| Both: `yarm:create-admin` asks for the name, email, and password | The same command with `--name`, `--email`, and `--password-env` |
| Both: the last step, verify the installation in a browser | The HTTP smoke test described in [What is checked](#what-is-checked) |

## In CI

`.gitlab-ci.yml` contains the checks as jobs:

| Job | Runs |
| --- | --- |
| `install-ubuntu-sqlite`, `install-ubuntu-mysql` | Automatically for merge requests, the default branch, and release tags. The job container itself is the fresh Ubuntu 24.04 system; MySQL runs as a GitLab service |
| `install-docker` | Started by hand. It needs a runner with the shell executor and Docker, because the check's Compose project mounts files of the job. The project's current runner uses the Docker executor, so run the Docker check by hand for now |

The Ubuntu jobs run on the GitLab instance runner with the Docker executor.
A release tag only gets a GitLab Release when both Ubuntu jobs passed. For
release tags, the jobs install the tagged release through the `vcs`
repository; otherwise the files of the commit. Each job keeps the report and
the step logs as an artifact for 30 days.

## Not covered yet

- The Docker check doesn't run in CI yet, because it needs a runner with the
  shell executor. Run it by hand before a release.
- The [Windows/WSL2 guide](windows.md) is only covered by the manual checklist.
- Optional packages are not installed by the checks, because none of them is
  public yet.
- No background import is started; the Docker check only confirms that the
  worker runs a test job. The Ubuntu guide leaves the worker to the
  [queue worker guide](../../README_QUEUE_WORKER.md), which isn't checked.

## Check an existing installation

The HTTP part of the checks also works on its own, against any running
installation. It creates one record whose title starts with
`Install validation`; delete it afterwards on a real installation.

```bash
ADMIN_EMAIL=admin@example.org ADMIN_PASSWORD='...' \
    bash scripts/validate-install/smoke-test.sh http://127.0.0.1:8000
```

The smoke test expects that visitors without a login don't see the record
list, which is YARM's default. For an installation with
`YARM_LOGIN_OBLIGATORY=false`, add `EXPECT_LOGIN_REQUIRED=0` to skip that
check.

## Manual checklist

Use this list where the automated checks can't run, for example for the
[Windows/WSL2 guide](windows.md) and for an Ubuntu server outside Docker.
Follow the guide on a clean system and tick each point:

| # | Check | Passed when |
| --- | --- | --- |
| 1 | Every command of the guide, in order | No command needs anything the guide doesn't say |
| 2 | `php -v`, `composer --version`, `php artisan --version` | PHP 8.4, Laravel 12 |
| 3 | `php artisan migrate` and the seeder | No errors |
| 4 | `yarm:create-admin` | The administrator is created |
| 5 | The smoke test (see [Check an existing installation](#check-an-existing-installation)) | Every line shows `OK` |
| 6 | In the browser: log in, add a record with a title, a year, and an author, find it with **Search** | All steps work |
| 7 | WSL2 only: open YARM from the Windows browser | The login page appears |

Record the result in the guide's **Tested setup** section: the date, the
platform and its version, PHP, Composer, Laravel, YARM Core and database
versions, and every step that failed, with its error message.
