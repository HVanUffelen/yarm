<?php
namespace Yarm\Yarm\Console;

use Illuminate\Console\Command;
use Yarm\Yarm\Services\GndLedgerProvisioner;

class PrepareGndLedgerCommand extends Command
{
    protected $signature='yarm:prepare-gnd {--app-user= : Actual PHP/queue user; required as root} {--check : Verify without creating directories}';
    protected $description='Prepare/check GND ledger and retry-backlog access without modifying request accounting';
    public function handle(GndLedgerProvisioner $provisioner): int
    {
        try {$this->line(json_encode($provisioner->prepare($this->option('app-user'),!$this->option('check')),JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));return self::SUCCESS;}
        catch (\Throwable $error) {$this->error($error->getMessage());return self::FAILURE;}
    }
}
