<?php
namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\Name;

/** Optional extension contract; Core has no dependency on an authority package. */
interface PersonAuthorityRetryBackend
{
    public function defer(string $provider,Name $name,int $retryAt,array $options=[]): void;
    public function retry(string $provider,int $limit): array;
    public function status(string $provider): array;
}
