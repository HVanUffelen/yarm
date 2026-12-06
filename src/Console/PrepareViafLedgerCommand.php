<?php
namespace Yarm\Yarm\Console;

use Illuminate\Console\Command;
use Yarm\Yarm\Services\ViafLedgerProvisioner;

class PrepareViafLedgerCommand extends Command
{
    protected $signature = 'yarm:prepare-viaf {--app-user= : PHP/queue user; required for privileged legacy file setup} {--check : Check only; do not create directories}';
    protected $description = 'Verify active VIAF accounting storage; prepare legacy ledger access when needed';
    public function handle(ViafLedgerProvisioner $provisioner): int
    {
        try {
            $result = $provisioner->prepare($this->option('app-user'), !$this->option('check'));
            $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            return self::SUCCESS;
        } catch (\Throwable $error) { $this->error($error->getMessage()); return self::FAILURE; }
    }
}
