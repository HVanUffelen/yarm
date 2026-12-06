<?php
namespace Yarm\Yarm\Contracts;

/** Optional shared provider policy, independent of the Authority package. */
interface WikidataRequestGate
{
    public function request(callable $send): mixed;
    public function clearDeferral(): void;
    public function retryAt(): ?int;
}
