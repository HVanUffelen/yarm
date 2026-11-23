<?php
namespace Yarm\Yarm\Services;

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/** Reuse a visible minute scheduler; otherwise append one managed user cron entry. */
class ViafSchedulerProvisioner
{
    public function cronLine(): string
    {
        foreach ([base_path(),PHP_BINARY] as $value) if (strpbrk($value,"\r\n\0") !== false) throw new \RuntimeException('Invalid scheduler path.');
        return '* * * * * cd '.str_replace('%','\\%',escapeshellarg(base_path())).' && '
            .str_replace('%','\\%',escapeshellarg(PHP_BINARY)).' artisan schedule:run >> /dev/null 2>&1 # YARM '.hash('sha256',base_path());
    }

    /** Native Windows has no cron; YARM publishes yarm-windows-tasks.ps1 for Task Scheduler instead. */
    public function onWindows(): bool
    {
        return PHP_OS_FAMILY === 'Windows';
    }

    public function windowsTaskCommand(): string
    {
        return 'powershell -ExecutionPolicy Bypass -File .\\yarm-windows-tasks.ps1 -Tasks Scheduler';
    }

    public function prepare(?string $appUser = null, string $mode = 'auto', string $authority = 'VIAF'): array
    {
        if (!in_array($mode,['auto','preserve','external'],true)) throw new \InvalidArgumentException('Use --scheduler=auto or --scheduler=external.');
        if ($this->onWindows()) {
            if ($mode === 'auto') throw new \RuntimeException('Windows has no cron. '.$authority.' setup is not complete. Use --scheduler=external, then create the scheduler task in PowerShell as administrator: '.$this->windowsTaskCommand());
            return ['status'=>$mode === 'external' ? 'external' : 'not_configured','windows_task'=>$this->windowsTaskCommand()];
        }
        $line = $this->cronLine();
        if ($mode === 'external') return ['status'=>'external','command'=>'php artisan schedule:work','cron_line'=>$line];
        foreach (array_merge(['/etc/crontab'],glob('/etc/cron.d/*') ?: []) as $file) {
            if (is_file($file) && is_readable($file) && $this->containsScheduler(file_get_contents($file))) {
                return ['status'=>'existing','source'=>$file];
            }
        }
        if (!($cron = (new ExecutableFinder)->find('crontab'))) {
            if ($mode === 'preserve') return ['status'=>'not_configured','cron_line'=>$line];
            throw new \RuntimeException('No crontab command is available. Install/start cron, or choose --scheduler=external for a host, Docker or Windows-managed scheduler. '.$authority.' setup is not complete.');
        }
        $appUser = $appUser ?: (getenv('APP_USER') ?: null);
        $prefix = [];
        if ($appUser && function_exists('posix_geteuid') && posix_geteuid() === 0 && posix_getpwnam($appUser)['uid'] !== 0) {
            $runuser = (new ExecutableFinder)->find('runuser');
            if (!$runuser) throw new \RuntimeException('Cannot configure scheduler as '.$appUser.': runuser is missing.');
            $prefix = [$runuser,'-u',$appUser,'--'];
            // An existing root scheduler may already cover this application.
            $root = new Process([$cron,'-l']); $root->setEnv(['LC_ALL'=>'C'])->run();
            if ($root->isSuccessful() && $this->containsScheduler($root->getOutput())) return ['status'=>'existing','source'=>'root crontab'];
        }
        $command = array_merge($prefix,[PHP_BINARY,'-r',self::INSTALL,$cron,$line,base_path(),
            storage_path('app/yarm/scheduler-backups'),hash('sha256',$appUser ?? (getenv('USER') ?: 'current')),$mode]);
        $process = new Process($command,sys_get_temp_dir());
        $process->setEnv(['LC_ALL'=>'C'])->setTimeout(30)->run();
        if (!$process->isSuccessful()) throw new \RuntimeException('Scheduler setup failed: '.trim($process->getErrorOutput()));
        return json_decode($process->getOutput(),true,512,JSON_THROW_ON_ERROR);
    }

    private function containsScheduler(string $text): bool
    {
        foreach (preg_split('/\R/',$text) as $line) {
            if (preg_match('/^\s*(?:#|$)/',$line) || !str_contains($line,'artisan')
                || !str_contains($line,'schedule:run') || !str_contains($line,base_path())) continue;
            if (preg_match('/^\s*\*\s+\*\s+\*\s+\*\s+\*\s+/',$line)) return true;
            throw new \RuntimeException('An existing Laravel scheduler for this application is not configured every minute. Adjust that entry instead of adding a duplicate.');
        }
        return false;
    }

    private const INSTALL = <<<'PHP'
[$script,$cron,$entry,$app,$backups,$owner,$mode] = $argv;
$lock = fopen(sys_get_temp_dir().'/yarm-crontab-'.$owner.'.lock','c');
if (!$lock || !flock($lock,LOCK_EX)) throw new RuntimeException('Cannot lock scheduler installation.');
chmod(sys_get_temp_dir().'/yarm-crontab-'.$owner.'.lock',0600);
function command(array $args, ?string $input=null): array {
    $p=proc_open($args,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
    if (!is_resource($p)) throw new RuntimeException('Cannot execute crontab.');
    if ($input !== null) fwrite($pipes[0],$input);
    fclose($pipes[0]); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]); return [proc_close($p),$out,$err];
}
try {
    [$code,$old,$error] = command([$cron,'-l']);
    if ($code !== 0 && !str_contains(strtolower($error),'no crontab')) throw new RuntimeException($error);
    foreach (preg_split('/\R/',$old) as $line) {
        if (!preg_match('/^\s*(?:#|$)/',$line) && str_contains($line,'schedule:run')
            && (str_contains($line,$app) || str_contains($line,hash('sha256',$app)))) {
            if (!preg_match('/^\s*\*\s+\*\s+\*\s+\*\s+\*\s+/',$line)) throw new RuntimeException('Existing application scheduler is not every minute; adjust it instead of adding a duplicate.');
            echo json_encode(['status'=>'existing','source'=>'application-user crontab']); exit(0);
        }
    }
    if ($mode === 'preserve') { echo json_encode(['status'=>'not_configured','cron_line'=>$entry]); exit(0); }
    if (!is_dir($backups) && !mkdir($backups,0700,true)) throw new RuntimeException('Cannot create private cron backup directory.');
    $backup=$backups.'/crontab-before-yarm-'.date('Ymd-His').'-'.bin2hex(random_bytes(5));
    if (file_put_contents($backup,$old,LOCK_EX) !== strlen($old)) throw new RuntimeException('Cron backup failed.');
    chmod($backup,0600);
    [$verifyCode,$verifyText,$verifyError]=command([$cron,'-l']);
    if (($verifyCode !== 0 && !str_contains(strtolower($verifyError),'no crontab')) || $verifyText !== $old) {
        throw new RuntimeException('Crontab changed or became unreadable during setup; no entry added. Retry after the concurrent edit.');
    }
    [$code,,$error]=command([$cron,'-'],rtrim($old,"\r\n")."\n".$entry."\n");
    if ($code !== 0) throw new RuntimeException('Crontab not installed: '.$error.' Backup: '.$backup);
    echo json_encode(['status'=>'created','source'=>'application-user crontab','backup'=>$backup,'cron_line'=>$entry]);
} catch (Throwable $error) { fwrite(STDERR,$error->getMessage().PHP_EOL); exit(1); }
finally { flock($lock,LOCK_UN); fclose($lock); }
PHP;
}
