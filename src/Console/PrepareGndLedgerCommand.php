<?php
namespace Yarm\Yarm\Console;

use Illuminate\Console\Command;
use Yarm\Yarm\Services\GndLedgerProvisioner;

class PrepareGndLedgerCommand extends Command
{
    protected $signature='yarm:prepare-gnd {--app-user= : PHP/queue user; required for privileged legacy file setup} {--check : Verify without creating directories}';
    protected $description='Verify active GND accounting and retries; prepare legacy files when needed';
    public function handle(GndLedgerProvisioner $provisioner): int
    {
        try {$this->line(json_encode($provisioner->prepare($this->option('app-user'),!$this->option('check')),JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));return self::SUCCESS;}
        catch (\Throwable $error) {$this->error($error->getMessage());return self::FAILURE;}
    }
}
