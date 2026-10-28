<?php

return [
    'enabled' => env('YARM_VIAF_BUDGET_ENABLED', env('APP_ENV') !== 'testing'),
    // All applications sharing an outbound IP must use the SAME absolute path.
    'ledger' => env('YARM_VIAF_BUDGET_PATH', '/var/lib/yarm/viaf/budget.json'),
    'daily_budget' => 800,
    'rolling_30_day_budget' => 9000,
    'provider_reserve' => 200,
    'backlog' => storage_path('app/yarm/viaf/name-retries.json'),
    'schedule_retries' => true,
    'retry_batch_size' => 25,
];
