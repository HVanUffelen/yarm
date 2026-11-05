<?php

return [
    'lookups_enabled' => env('YARM_VIAF_ENABLED', env('YARM_VIAF', config('yarm.viaf', true))),
    'enabled' => env('YARM_VIAF_BUDGET_ENABLED', env('APP_ENV') !== 'testing'),
    // Fresh standalone installs stay inside normal Laravel storage. Preserve
    // the existing shared ledger when upgrading deployments of Core 0.8.32.
    'ledger' => env('YARM_VIAF_BUDGET_PATH', is_file('/var/lib/yarm/viaf/budget.json')
        ? '/var/lib/yarm/viaf/budget.json' : storage_path('app/yarm/viaf/budget.json')),
    'daily_budget' => 800,
    'rolling_30_day_budget' => 9000,
    // Automatic imports/retries stop while this much shared capacity remains.
    // Manual modal requests still obey the full budget and provider pauses.
    'manual_daily_reserve' => (int) env('YARM_VIAF_MANUAL_DAILY_RESERVE', 200),
    'manual_rolling_30_day_reserve' => (int) env('YARM_VIAF_MANUAL_ROLLING_RESERVE', 1000),
    'provider_reserve' => 200,
    'backlog' => storage_path('app/yarm/viaf/name-retries.json'),
    'schedule_retries' => true,
    'retry_batch_size' => 25,
];
