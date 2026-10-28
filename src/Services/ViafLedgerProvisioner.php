<?php
namespace Yarm\Yarm\Services;

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/** Provision the configured directory, never initialize/reset request accounting. */
class ViafLedgerProvisioner
{
    public function prepare(?string $appUser = null, bool $create = true): array
    {
        if (config('yarm-viaf.enabled') === null) throw new \RuntimeException('VIAF configuration is missing from the cache. Run php artisan config:clear before installing.');
        if (!config('yarm-viaf.enabled') || !config('yarm-viaf.lookups_enabled', true)) return ['enabled'=>false];
        $path = config('yarm-viaf.ledger');
        if (!is_string($path) || $path === '' || !preg_match('~^(?:/|[A-Za-z]:[\\\\/])~', $path)
            || basename($path) === '' || is_dir($path)) {
            throw new \RuntimeException('YARM_VIAF_BUDGET_PATH must be an absolute ledger FILE path.');
        }
        $appUser = $appUser ?: (getenv('APP_USER') ?: null);
        $uid = function_exists('posix_geteuid') ? posix_geteuid() : null;
        $target = null;
        if ($appUser !== null) {
            if (!function_exists('posix_getpwnam') || !($target = posix_getpwnam($appUser))) {
                throw new \RuntimeException('Cannot resolve application user '.$appUser.'. Provision/check the directory as the actual PHP user.');
            }
            if ($uid !== 0 && $uid !== $target['uid']) throw new \RuntimeException('Run provisioning as root or as '.$appUser.'.');
        } elseif ($uid === 0) {
            throw new \RuntimeException('Running as root: specify --app-user=www-data (or your actual PHP user). Root writability does not prove application access.');
        }

        $dir = dirname($path);
        $missing = [];
        for ($parent=$dir; !is_dir($parent); $parent=dirname($parent)) {
            if (file_exists($parent) || is_link($parent) || dirname($parent) === $parent) throw new \RuntimeException('Invalid VIAF directory ancestor: '.$parent);
            $missing[] = $parent;
        }
        if (!$create && $missing) throw new \RuntimeException('VIAF ledger directory is missing: '.$dir);
        foreach (array_reverse($missing) as $parent) {
            // Existing directories/permissions belong to the installation: never recursively chmod/chown them.
            if (!@mkdir($parent, 02770)) {
                if (is_dir($parent)) continue; // Another deployment created it: preserve its permissions.
                throw new \RuntimeException('Cannot create '.$parent.'. Provision it with a privileged deployment step.');
            }
            if ($uid === 0 && $target && !chgrp($parent, $target['gid'])) throw new \RuntimeException('Cannot assign application group to '.$parent);
            if (!chmod($parent, 02770)) throw new \RuntimeException('Cannot set application directory permissions: '.$parent);
        }

        $command = [PHP_BINARY, '-r', self::PROBE, $path];
        if ($uid === 0 && $target && $target['uid'] !== 0) {
            $runuser = (new ExecutableFinder)->find('runuser');
            if (!$runuser) throw new \RuntimeException('runuser is needed to verify access as '.$appUser.'. Run --check as that user instead.');
            $command = array_merge([$runuser, '-u', $appUser, '--'], $command);
        }
        $probe = new Process($command, sys_get_temp_dir());
        $probe->setTimeout(15)->run();
        if (!$probe->isSuccessful()) throw new \RuntimeException('VIAF ledger access check failed'.($appUser ? ' for '.$appUser : '').': '.trim($probe->getErrorOutput()));
        return ['enabled'=>true, 'ledger'=>$path, 'directory'=>$dir, 'app_user'=>$appUser ?? 'current process user',
            'created_directories'=>array_reverse($missing), 'ledger_exists'=>is_file($path)];
    }

    private const PROBE = <<<'PHP'
$path = $argv[1];
$dir = dirname($path);
$source = $dir.'/.yarm-viaf-probe-'.bin2hex(random_bytes(8));
$dest = $source.'.renamed';
try {
    foreach ([$path, $path.'.lock'] as $existing) {
        if (is_link($existing)) throw new RuntimeException('Refusing symlink state file: '.$existing);
        if (file_exists($existing) && (!is_file($existing) || !is_readable($existing) || !is_writable($existing))) {
            throw new RuntimeException('Existing state file must be readable/writable: '.$existing);
        }
    }
    if (is_file($path)) {
        $state = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($state)) throw new RuntimeException('Invalid existing ledger; preserve and inspect it.');
    }
    $file = @fopen($source, 'x');
    if (!$file) throw new RuntimeException('Cannot create a file in '.$dir);
    $written = fwrite($file, 'probe');
    fclose($file);
    if ($written !== 5) throw new RuntimeException('Cannot write probe.');
    if (!@rename($source, $dest)) throw new RuntimeException('Cannot atomically replace files in '.$dir);
    if (!unlink($dest)) throw new RuntimeException('Cannot remove probe in '.$dir);
} catch (Throwable $error) {
    @unlink($source); @unlink($dest);
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
}
PHP;
}
