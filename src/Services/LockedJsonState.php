<?php
namespace Yarm\Yarm\Services;

/** Atomic local-filesystem state. A separate flock survives ledger replacement. */
class LockedJsonState
{
    public function update(string $path, callable $callback): mixed
    {
        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0770, true) && !is_dir($dir)) throw new \RuntimeException('Cannot create VIAF state directory: '.$dir);
        $lock = @fopen($path.'.lock', 'c');
        if (!$lock) throw new \RuntimeException('Cannot lock VIAF state: '.$path);
        @chmod($path.'.lock', 0660);
        try {
            if (!flock($lock, LOCK_EX)) throw new \RuntimeException('Cannot acquire VIAF state lock.');
            $state = is_file($path) ? json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) : [];
            if (!is_array($state)) throw new \RuntimeException('Invalid VIAF state; preserve it for inspection.');
            $result = $callback($state);
            $temp = $path.'.tmp-'.bin2hex(random_bytes(6));
            $bytes = json_encode($state, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            if (file_put_contents($temp, $bytes, LOCK_EX) !== strlen($bytes)) throw new \RuntimeException('Cannot persist VIAF state.');
            chmod($temp, 0660);
            // Root-run maintenance must retain the shared worker group when
            // atomic replacement creates a new inode owned by root.
            $group=filegroup($path.'.lock');
            if ($group!==false && filegroup($temp)!==$group && !@chgrp($temp,$group)) {
                @unlink($temp);
                throw new \RuntimeException('Cannot preserve shared state group: '.$path);
            }
            if (!rename($temp, $path)) throw new \RuntimeException('Cannot replace VIAF state.');
            return $result;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
