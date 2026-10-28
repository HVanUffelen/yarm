<?php
namespace Yarm\Yarm\Console;

use Illuminate\Console\Command;
use Yarm\Yarm\Services\ViafNameRetryService;
use Yarm\Yarm\Services\ViafRequestBudget;

class RetryViafNamesCommand extends Command
{
    protected $signature = 'yarm:retry-viaf {--status : Show quota and backlog without provider calls} {--limit=25 : Maximum pending names to process; 1..100}';
    protected $description = 'Resume quota-deferred contributor lookups, preserving reviewed fields and existing identifiers';
    public function handle(ViafNameRetryService $retry, ViafRequestBudget $budget): int
    {
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT);
        if ($limit < 1 || $limit > 100) { $this->error('Use --limit=1..100.'); return self::FAILURE; }
        if (!config('yarm-viaf.lookups_enabled', true)) {
            $this->line('VIAF lookups are disabled. Existing retry and quota state is preserved.');
            return self::SUCCESS;
        }
        if (!config('yarm-viaf.enabled')) { $this->error('Shared VIAF guard is disabled.'); return self::FAILURE; }
        try {
            $result = $this->option('status') ? $retry->status() : $retry->retry($limit);
            $this->line(json_encode(['quota'=>$budget->status(), 'retry'=>$result], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            return self::SUCCESS;
        } catch (\Throwable $error) { $this->error($error->getMessage()); return self::FAILURE; }
    }
}
