<?php
namespace Yarm\Yarm\Services;

/** Change only explicitly selected installation settings in Laravel's .env. */
class AuthorityInstallationEnvironment
{
    public function write(string $authority, array $settings): ?string
    {
        $allowed = match ($authority) {
            'viaf' => ['YARM_VIAF_ENABLED','YARM_VIAF_BUDGET_PATH'],
            'gnd' => ['YARM_GND_FIRST_ENABLED','YARM_GND_LEDGER','YARM_GND_REQUESTS_PER_MINUTE'],
            default => throw new \InvalidArgumentException('Unknown authority provider.'),
        };
        $label = strtoupper($authority);
        $path = app()->environmentFilePath();
        if (!is_file($path) || is_link($path)) throw new \RuntimeException('A regular application .env file is required to save the ' . $label . ' choice.');
        $original = file_get_contents($path);
        if ($original === false) throw new \RuntimeException('Cannot read application .env; no settings changed.');
        $next = $original;
        foreach ($settings as $key=>$value) {
            if (!in_array($key,$allowed,true)) throw new \InvalidArgumentException('Unsupported installation setting.');
            if (strpbrk((string)$value,"\r\n\0") !== false) throw new \InvalidArgumentException('Invalid installation setting value.');
            $encoded = is_bool($value) ? ($value ? 'true' : 'false') : '"'.str_replace(['\\','"','$'],['\\\\','\\"','\\$'],(string)$value).'"';
            $pattern = '/^[\t ]*(?:export[\t ]+)?'.preg_quote($key,'/').'[\t ]*=[^\r\n]*/m';
            if (preg_match_all($pattern,$next) > 1) throw new \RuntimeException('Duplicate '.$key.' entries in .env; resolve them before configuring ' . $label . '.');
            $line = $key.'='.$encoded;
            $next = preg_match($pattern,$next) ? preg_replace_callback($pattern,fn()=>$line,$next)
                : rtrim($next,"\r\n")."\n".$line."\n";
        }
        if ($next === $original) return null;
        $dir = storage_path('app/yarm/config-backups');
        if (!is_dir($dir) && !mkdir($dir,0700,true) && !is_dir($dir)) throw new \RuntimeException('Cannot create private configuration backup directory.');
        $backup = $dir.'/.env-'.$authority.'-'.date('Ymd-His').'-'.bin2hex(random_bytes(5));
        if (file_put_contents($backup,$original,LOCK_EX) !== strlen($original)) throw new \RuntimeException('Cannot back up .env; no settings changed.');
        chmod($backup,0600);
        $temp = $path.'.'.$authority.'-'.bin2hex(random_bytes(5));
        $stat = stat($path);
        if (file_put_contents($temp,$next,LOCK_EX) !== strlen($next)) throw new \RuntimeException('Cannot write installation settings. Backup: '.$backup);
        if (!chmod($temp,$stat['mode'] & 0777)
            || (fileowner($temp) !== $stat['uid'] && !@chown($temp,$stat['uid']))
            || (filegroup($temp) !== $stat['gid'] && !@chgrp($temp,$stat['gid']))) {
            @unlink($temp);
            throw new \RuntimeException('Cannot preserve .env ownership/permissions; no settings changed. Backup: '.$backup);
        }
        if (file_get_contents($path) !== $original || !rename($temp,$path)) {
            @unlink($temp);
            throw new \RuntimeException('.env changed concurrently or could not be replaced; backup: '.$backup);
        }
        return $backup;
    }
}
