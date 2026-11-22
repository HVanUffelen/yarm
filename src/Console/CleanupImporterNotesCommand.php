<?php

namespace Yarm\Yarm\Console;

use Illuminate\Console\Command;
use Yarm\Yarm\Services\ImportNoteService;
use Yarm\Yarm\Services\ReferenceDataResolver;

class CleanupImporterNotesCommand extends Command
{
    protected $signature = 'yarm:cleanup-importer-notes
                            {--status=Checked,Auto-checked : Comma-separated status names or IDs to clean}
                            {--limit=0 : Maximum refs to inspect, 0 means no limit}
                            {--dry-run : Report matching refs without changing notes}';

    protected $description = 'Remove temporary importer and import auto-check notes from refs with checked statuses';

    public function handle(ImportNoteService $importNoteService, ReferenceDataResolver $referenceData): int
    {
        $statusIds = $this->parseStatusIds((string) $this->option('status'), $referenceData);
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

    private function parseStatusIds(string $value, ReferenceDataResolver $referenceData): array
    {
        $ids = array_map(
            static fn ($status): int => $referenceData->statusId(trim($status)),
            explode(',', $value)
        );

        return array_values(array_unique(array_filter($ids)));
    }
}
