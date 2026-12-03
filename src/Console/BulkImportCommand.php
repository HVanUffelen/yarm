<?php
namespace Yarm\Yarm\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Yarm\Yarm\Models\BulkImportRun;
use Yarm\Yarm\Services\BulkImportService;

class BulkImportCommand extends Command
{
    protected $signature='yarm:bulk-import {file? : Server-side MARCXML path} {--source= : Registered profile, e.g. ANL or DNB} {--user= : Import owner ID} {--run= : Existing bulk run ID} {--action=status : status, pause, resume or retry}';
    protected $description='Queue a streaming MARCXML import or inspect/control an existing bulk run';
    public function handle(BulkImportService $bulk): int
    {
        try {
            if (!Auth::loginUsingId((int) $this->option('user')) || !in_array(Auth::user()->enabled,[true,1,'1','true'],true) || !Gate::allows('import-ref')) throw new \RuntimeException('Choose an active user with import permission using --user.');
            if ($this->option('run')) {
                $run=BulkImportRun::findOrFail((int) $this->option('run')); $bulk->authorize($run);
                if ($this->option('action')!=='status') $bulk->control($run,$this->option('action'));
            } else {
                if (!$this->argument('file') || !$this->option('source')) throw new \RuntimeException('Provide a file, --source and --user.');
                $run=$bulk->create($this->argument('file'),$this->option('source'),(int) Auth::id());
            }
            $this->line(json_encode(['id'=>$run->id,'status'=>$run->fresh()->status,'counts'=>$bulk->counts($run->id)],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
            return self::SUCCESS;
        } catch (\Throwable $error) { $this->error($error->getMessage()); return self::FAILURE; }
        finally { Auth::logout(); }
    }
}
