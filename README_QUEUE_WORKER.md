# YARM Queue Worker

YARM background imports use Laravel queues. This is required for:

- normal YARM imports started from `/import`
- iConTxt printed bibliography imports started from `/import`
- any future package importer that uses `Yarm\Yarm\Services\ImportRunService`

## Local Setup

Use a queue connection that does not execute jobs inside the HTTP request:

```env
QUEUE_CONNECTION=database
DB_QUEUE=yarm
YARM_BACKGROUND_IMPORTS=true
```

`DB_QUEUE` is the Laravel queue name stored in the `jobs.queue` column. Give
each deployed instance a clear name when several YARM applications run on the
same server, for example `yarm4dev`, `y4phaidra`, or `removed-installation`. A worker must
listen to the same name used when jobs are dispatched.

Then clear cached config:

```bash
php artisan config:clear
```

Run migrations for the jobs table and import-run table:

```bash
php artisan migrate --path=vendor/yarm/yarm/src/database/migrations/0001_01_01_000002_create_jobs_table.php --force
php artisan migrate --path=vendor/yarm/yarm/src/database/migrations/2026_05_27_000003_create_yarm_import_runs_table.php --force
```

Start a worker:

```bash
php artisan queue:work --tries=1 --timeout=0
```

With the current Docker container in this project, the equivalent command is:

```bash
docker exec -d yarmtest12-laravel.test-1 php artisan queue:work --tries=1 --timeout=0
```

After code changes, restart workers so they load the new code:

```bash
php artisan queue:restart
```

## Readiness Check

YARM only shows the `Process import in background` checkbox when the Laravel installation is prepared for background imports. The shared readiness check is implemented in:

```text
Yarm\Yarm\Services\ImportRunService::backgroundImportsAvailable()
```

It requires:

- `YARM_BACKGROUND_IMPORTS=true`
- `QUEUE_CONNECTION` is not `sync`
- the `yarm_import_runs` table exists
- when `QUEUE_CONNECTION=database`, the `jobs` table exists

The explicit feature switch keeps the checkbox hidden until an administrator has provisioned a persistent worker. The readiness check cannot prove that the worker remains running. If the checkbox is visible but imports stay in `queued`, check the worker process with `systemctl status ...` or `php artisan queue:work`.

## Production Setup

In production, run the queue worker under a process supervisor such as Supervisor or systemd. The worker must be restarted after deployments.

`php artisan yarm:install` publishes a systemd template to:

```text
yarm-queue.service.example
```

If the server hosts more than one Laravel/YARM instance, create one service per instance. The service name and `WorkingDirectory` must match the instance.

The systemd service name and Laravel queue name are separate settings. For
example, the service `removed-installation-queue.service` can consume the Laravel queue
`y4phaidra`. Configure the application with:

```env
QUEUE_CONNECTION=database
DB_QUEUE=y4phaidra
YARM_BACKGROUND_IMPORTS=true
```

Then either let `queue:work` read `DB_QUEUE` from Laravel configuration or make
the queue explicit in the unit:

```ini
ExecStart=/usr/bin/php artisan queue:work database --queue=y4phaidra --tries=1 --timeout=0
```

Example for an instance installed in `/var/www/removed-installation`:

```bash
cd /var/www/removed-installation

php artisan vendor:publish --provider="Yarm\Yarm\YarmServiceProvider" --tag=queue-worker --force

cp yarm-queue.service.example removed-installation-queue.service
sed -i 's#Description=.*#Description=YARM Laravel Queue Worker for removed-installation#' removed-installation-queue.service
sed -i 's#WorkingDirectory=/path/to/yarm#WorkingDirectory=/var/www/removed-installation#' removed-installation-queue.service

cat removed-installation-queue.service
```

The file must contain the real app path:

```ini
[Unit]
Description=YARM Laravel Queue Worker for removed-installation
After=network.target

[Service]
User=www-data
Group=www-data
WorkingDirectory=/var/www/removed-installation
ExecStart=/usr/bin/php artisan queue:work --tries=1 --timeout=0
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

Then install and start the service:

```bash
sudo cp removed-installation-queue.service /etc/systemd/system/removed-installation-queue.service
sudo systemctl daemon-reload
sudo systemctl enable --now removed-installation-queue
sudo systemctl status removed-installation-queue
```

The status should show:

```text
Active: active (running)
```

Then verify Laravel uses the database queue:

```bash
cd /var/www/removed-installation
php artisan tinker --execute="echo 'connection='.config('queue.default').PHP_EOL; echo 'queue='.config('queue.connections.database.queue').PHP_EOL; echo 'jobs='.DB::table('jobs')->count().PHP_EOL;"
```

Recommended worker command:

```bash
php artisan queue:work --tries=1 --timeout=0
```

Use `--tries=1` because importer jobs track their own failed state in `yarm_import_runs`. Use `--timeout=0` because large imports and AI-backed importers can run longer than Laravel's default timeout.

Use the matching service name when restarting after deployment:

```bash
cd /var/www/removed-installation
php artisan queue:restart
sudo systemctl restart removed-installation-queue
```

For another instance, repeat the same process with a different service name and path, for example `removed-installation-queue` with `WorkingDirectory=/var/www/removed-installation`.

## How Import Runs Are Stored

The shared table is:

```text
yarm_import_runs
```

Important columns:

- `type`: importer type, for example `yarm` or `icontxt_bibliographic`
- `status`: `queued`, `running`, `completed`, or `failed`
- `processed`, `imported`, `updated`, `skipped`, `failed`: progress counters
- `last_ref_id`: last imported YARM ref
- `skipped_records`: downloadable records that were not imported
- `error`: job failure message

The shared status route is:

```text
/import-runs/{id}
```

The skipped-record download route is:

```text
/import-runs/{id}/skipped
```

## Troubleshooting

If an import stays in `queued`, check:

- `QUEUE_CONNECTION` is not `sync`
- the worker queue matches `DB_QUEUE`
- the `yarm_import_runs` table exists
- the jobs table exists
- a queue worker is running
- cached config was cleared after changing `.env`

If an old error repeats after a code fix, restart the worker:

```bash
php artisan queue:restart
```

If the worker is run manually with Docker, start it again after the restart signal:

```bash
docker exec -d yarmtest12-laravel.test-1 php artisan queue:work --tries=1 --timeout=0
```
