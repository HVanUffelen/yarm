<?php
namespace Yarm\Yarm\Console;

use Illuminate\Console\Command;
use Yarm\Yarm\Services\ViafInstallationWorkflow;

class ConfigureViafCommand extends Command
{
    protected $signature = 'yarm:configure-viaf {mode=on : on, off, or keep} {--app-user= : PHP/queue user for privileged setup} {--ledger= : Shared ledger file for multiple installations} {--scheduler=auto : auto creates/reuses cron; external uses an existing host/container scheduler}';
    protected $description = 'Enable/disable VIAF and prepare its ledger and retry scheduler without resetting existing quota data';
    public function handle(ViafInstallationWorkflow $workflow): int
    {
        try {
            $result = $workflow->configure($this->argument('mode'),$this->option('app-user'),$this->option('scheduler'),$this->option('ledger'));
            $this->call('config:clear');
            $this->line(json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
            if ($result['enabled'] && isset($result['scheduler']['windows_task'])) {
                $this->line('Windows has no cron. Create the scheduler task in PowerShell as administrator:');
                $this->line($result['scheduler']['windows_task']);
            } elseif ($result['enabled']) $this->line('Cron must be running, or an external scheduler must execute Laravel schedule:run each minute.');
            $this->line('Reload long-running workers after changing VIAF settings.');
            return self::SUCCESS;
        } catch (\Throwable $error) { $this->error($error->getMessage()); return self::FAILURE; }
    }
}
