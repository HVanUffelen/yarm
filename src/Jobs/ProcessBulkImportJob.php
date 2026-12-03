<?php
namespace Yarm\Yarm\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessBulkImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries=1;
    public int $timeout=900;
    public function __construct(public readonly int $runId) { $this->onQueue('bulk-imports'); }
    public function handle(): void { app(\Yarm\Yarm\Services\BulkImportService::class)->work($this->runId); }
    public function failed(?\Throwable $error): void
    {
        \Yarm\Yarm\Models\BulkImportRun::whereKey($this->runId)->where('status','!=','paused')
            ->update(['status'=>'interrupted','error'=>'Worker interrupted. Committed receipts are retained; resume after the worker lease expires.']);
    }
}
