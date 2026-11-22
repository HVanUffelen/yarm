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
same server, for example `catalog-a` or `catalog-b`. A worker must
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

With a Docker container, the equivalent command is:

```bash
docker exec -d your-app-container php artisan queue:work --tries=1 --timeout=0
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

The explicit feature switch keeps the checkbox hidden until an administrator has provisioned a persistent worker. The readiness check cannot prove that the worker remains running. If the checkbox is visible but imports stay in `queued`, check the worker process with `systemctl status ...` or `php artisan queue:work`. On native Windows, check the worker task with `Get-ScheduledTask` (see [Background imports and the scheduler](docs/installation/windows.md#background-imports-and-the-scheduler)).

## Production Setup

In production, run the queue worker under a process supervisor such as Supervisor or systemd. The worker must be restarted after deployments.

On native Windows, which has no systemd, use Windows Task Scheduler instead. On Windows, `php artisan yarm:install` publishes `yarm-windows-tasks.ps1`, which creates the tasks; see [Background imports and the scheduler](docs/installation/windows.md#background-imports-and-the-scheduler). The rest of this section is for Linux.

`php artisan yarm:install` publishes a systemd template to:

```text
yarm-queue.service.example
```

If the server hosts more than one Laravel/YARM instance, create one service per instance. The service name and `WorkingDirectory` must match the instance.

The systemd service name and Laravel queue name are separate settings. For
example, the service `yarm-catalog-a-queue.service` can consume the Laravel
queue `catalog-a`. Configure the application with:

```env
QUEUE_CONNECTION=database
DB_QUEUE=catalog-a
YARM_BACKGROUND_IMPORTS=true
```

Then either let `queue:work` read `DB_QUEUE` from Laravel configuration or make
the queue explicit in the unit:

```ini
ExecStart=/usr/bin/php artisan queue:work database --queue=catalog-a --tries=1 --timeout=0
```

Example for an instance installed in `/var/www/yarm`:

```bash
cd /var/www/yarm

php artisan vendor:publish --provider="Yarm\Yarm\YarmServiceProvider" --tag=queue-worker --force

cp yarm-queue.service.example yarm-catalog-a-queue.service
sed -i 's#Description=.*#Description=YARM Laravel Queue Worker for catalog-a#' yarm-catalog-a-queue.service
sed -i 's#WorkingDirectory=/path/to/yarm#WorkingDirectory=/var/www/yarm#' yarm-catalog-a-queue.service

cat yarm-catalog-a-queue.service
```

The file must contain the real app path:

```ini
[Unit]
Description=YARM Laravel Queue Worker for catalog-a
After=network.target

[Service]
User=www-data
Group=www-data
WorkingDirectory=/var/www/yarm
ExecStart=/usr/bin/php artisan queue:work --tries=1 --timeout=0
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

Then install and start the service:

```bash
sudo cp yarm-catalog-a-queue.service /etc/systemd/system/yarm-catalog-a-queue.service
sudo systemctl daemon-reload
sudo systemctl enable --now yarm-catalog-a-queue
sudo systemctl status yarm-catalog-a-queue
```

The status should show:

```text
Active: active (running)
```

Then verify Laravel uses the database queue:

```bash
cd /var/www/yarm
php artisan tinker --execute="echo 'connection='.config('queue.default').PHP_EOL; echo 'queue='.config('queue.connections.database.queue').PHP_EOL; echo 'jobs='.DB::table('jobs')->count().PHP_EOL;"
```

Recommended worker command:

```bash
php artisan queue:work --tries=1 --timeout=0
```

Use `--tries=1` because importer jobs track their own failed state in `yarm_import_runs`. Use `--timeout=0` because large imports and AI-backed importers can run longer than Laravel's default timeout.

Use the matching service name when restarting after deployment:

```bash
cd /var/www/yarm
php artisan queue:restart
sudo systemctl restart yarm-catalog-a-queue
```

For another instance, repeat the same process with a different service name,
queue name, and application path.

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
docker exec -d your-app-container php artisan queue:work --tries=1 --timeout=0
```
