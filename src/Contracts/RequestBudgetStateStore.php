<?php
namespace Yarm\Yarm\Contracts;

/** Optional shared provider accounting; Core retains its standalone fallback. */
interface RequestBudgetStateStore
{
    public function update(string $provider, callable $operation): mixed;
}
