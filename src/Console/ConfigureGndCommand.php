<?php
namespace Yarm\Yarm\Console;

use Illuminate\Console\Command;
use Yarm\Yarm\Services\GndInstallationWorkflow;

class ConfigureGndCommand extends Command
{
    protected $signature='yarm:configure-gnd {mode=on : on, off or keep} {--app-user= : Actual PHP/queue user} {--ledger= : Absolute shared GND ledger file} {--requests-per-minute= : Shared rate, 1..6000} {--scheduler=auto : auto, preserve or external}';
    protected $description='Configure GND-first enrichment, permissions and the shared Laravel scheduler without resetting request history';
    public function handle(GndInstallationWorkflow $workflow): int
    {
        try {
            $raw=$this->option('requests-per-minute');$rate=null;
            if ($raw!==null && (($rate=filter_var($raw,FILTER_VALIDATE_INT))===false || $rate<1 || $rate>6000)) throw new \InvalidArgumentException('Use --requests-per-minute=1..6000.');
            $result=$workflow->configure($this->argument('mode'),$this->option('app-user'),$this->option('scheduler'),$this->option('ledger'),$rate);
            if ($this->call('config:clear')!==self::SUCCESS) throw new \RuntimeException('Settings saved; configuration cache could not be cleared. Run php artisan config:clear.');
            $this->line(json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
            if ($result['enabled'] && isset($result['scheduler']['windows_task'])) $this->line($result['scheduler']['windows_task']);
            elseif ($result['enabled']) $this->line('Cron or your external scheduler must run Laravel schedule:run each minute. GND retries run every five minutes.');
            $this->line('Reload long-running workers after changing GND settings. Existing GND/VIAF state is preserved.');
            return self::SUCCESS;
        } catch (\Throwable $error) {$this->error($error->getMessage());return self::FAILURE;}
    }
}
