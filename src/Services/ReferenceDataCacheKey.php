<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\DB;

class ReferenceDataCacheKey
{
    public static function for(string $key): string
    {
        // Recompute from the active connection so a switch within one process
        // cannot reuse mappings from the previous database. Never include secrets.
        $connection = DB::connection();
        $identity = [
            $connection->getName(),
            $connection->getConfig('driver'),
            $connection->getConfig('host'),
            $connection->getConfig('port'),
            $connection->getConfig('unix_socket'),
            $connection->getDatabaseName(),
            $connection->getTablePrefix(),
        ];

        return 'yarm.reference-data.v2.' . hash('sha256', json_encode($identity, JSON_THROW_ON_ERROR)) . '.' . $key;
    }
}
