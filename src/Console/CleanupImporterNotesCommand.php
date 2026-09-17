<?php

namespace Yarm\Yarm\Console;

use Illuminate\Console\Command;
use Yarm\Yarm\Services\ImportNoteService;

class CleanupImporterNotesCommand extends Command
{
    protected $signature = 'yarm:cleanup-importer-notes
                            {--status=1,5 : Comma-separated status IDs to clean, default Checked and Auto-checked}
                            {--limit=0 : Maximum refs to inspect, 0 means no limit}
                            {--dry-run : Report matching refs without changing notes}';

    protected $description = 'Remove temporary importer and import auto-check notes from refs with checked statuses';

    public function handle(ImportNoteService $importNoteService): int
    {
        $statusIds = $this->parseStatusIds((string) $this->option('status'));
        if ($statusIds === []) {
            $this->error('No valid status IDs given.');
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $limit = max(0, (int) $this->option('limit'));
        $stats = $importNoteService->cleanupForStatuses($statusIds, $dryRun, $limit);

        $this->line('Status IDs: ' . implode(',', $statusIds));
        $this->line('Matched refs with importer or auto-check notes: ' . $stats['matched']);
        $this->line(($dryRun ? 'Would clean' : 'Cleaned') . ': ' . $stats['changed']);

        return self::SUCCESS;
    }

    private function parseStatusIds(string $value): array
    {
        return array_values(array_unique(array_filter(array_map(
            static fn ($id): int => (int) trim($id),
            explode(',', $value)
        ))));
    }
}
