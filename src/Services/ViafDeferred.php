<?php
namespace Yarm\Yarm\Services;

class ViafDeferred extends \RuntimeException
{
    public function __construct(public readonly int $retryAt, string $reason)
    {
        parent::__construct($reason);
    }
}
