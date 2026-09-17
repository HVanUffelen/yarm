<?php

namespace Yarm\Yarm\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Yarm\Yarm\Http\Controllers\ImportController;
use Yarm\Yarm\Models\ImportRun;

class ProcessYarmImportRunJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 0;

    public function __construct(private readonly int $importRunId)
    {
    }

    public function handle(): void
    {
        $importRun = ImportRun::findOrFail($this->importRunId);

        app(ImportController::class)->runQueuedImport($importRun);
    }
}
