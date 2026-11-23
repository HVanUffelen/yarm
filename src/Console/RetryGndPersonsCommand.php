<?php

namespace Yarm\Yarm\Console;

use Illuminate\Console\Command;
use Yarm\Yarm\Services\GndPersonRetryService;

class RetryGndPersonsCommand extends Command
{
    protected $signature='yarm:retry-gnd {--status} {--limit=25}';
    protected $description='Resume deferred GND person retrieval without invoking VIAF';
    public function handle(GndPersonRetryService $retry): int
    {
        $limit=filter_var($this->option('limit'),FILTER_VALIDATE_INT);
        if (!$limit||$limit<1||$limit>100) {$this->error('Use --limit=1..100.');return self::FAILURE;}
        try {$this->line(json_encode($this->option('status')?$retry->status():$retry->retry($limit),JSON_THROW_ON_ERROR));return self::SUCCESS;}
        catch (\Throwable $e) {$this->error($e->getMessage());return self::FAILURE;}
    }
}
