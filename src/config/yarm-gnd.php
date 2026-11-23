<?php

return [
    // Opt in after installing compatible Core and LOD releases together.
    'enabled' => env('YARM_GND_FIRST_ENABLED', false),
    'throttle_enabled' => true,
    'backlog' => storage_path('app/yarm/gnd/person-retries.json'),
    'schedule_retries' => true,
    'retry_batch_size' => 25,
    // Configure the same absolute path for applications sharing one host/IP.
    'ledger' => env('YARM_GND_LEDGER', storage_path('app/yarm/gnd/requests.json')),
    'requests_per_minute' => (int) env('YARM_GND_REQUESTS_PER_MINUTE', 60),
];
