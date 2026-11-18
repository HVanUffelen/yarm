<?php
namespace Yarm\Yarm\Services;

use RuntimeException;
use ZipArchive;

/** Validate every member before consumers read or write archive content. */
class SafeZipArchive
{
    public function inspect(ZipArchive $zip): array
    {
        $maxEntries = (int) config('yarm.archive_limits.entries', 2000);
        $maxMember = (int) config('yarm.archive_limits.member_bytes', 32 * 1024 * 1024);
        $maxTotal = (int) config('yarm.archive_limits.total_bytes', 128 * 1024 * 1024);
        if ($zip->numFiles < 1 || $zip->numFiles > $maxEntries) { throw new RuntimeException('Archive member limit exceeded.'); }
        $entries = []; $names = []; $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if (!$stat || !is_string($stat['name'] ?? null)) { throw new RuntimeException('Invalid archive metadata.'); }
            $raw = $stat['name']; $directory = str_ends_with($raw, '/'); $name = $directory ? substr($raw, 0, -1) : $raw;
            $segments = explode('/', $name);
            if ($name === '' || strlen($name) > 1024 || str_contains($name, '\\') || str_contains($name, ':')
                || preg_match('/\p{C}/u', $name) !== 0 || array_intersect($segments, ['', '.', '..'])
                || array_filter($segments, fn ($part) => strlen($part) > 240)) {
                throw new RuntimeException('Unsafe archive member path.');
            }
            $key = mb_strtolower($name, 'UTF-8');
            if (isset($names[$key])) { throw new RuntimeException('Duplicate archive member path.'); }
            $names[$key] = $directory;
            $opsys = 0; $attributes = 0;
            if (!$zip->getExternalAttributesIndex($i, $opsys, $attributes)) { throw new RuntimeException('Missing archive attributes.'); }
            $kind = ($attributes >> 16) & 0170000;
            if ($opsys === 3 && ($kind !== 0 && $kind !== ($directory ? 0040000 : 0100000))) {
                throw new RuntimeException('Links and special archive entries are not supported.');
            }
            $size = $stat['size'] ?? -1;
            if (!is_int($size) || $size < 0 || $size > $maxMember || ($directory && $size !== 0)
                || ($stat['encryption_method'] ?? 0) !== 0 || ($total += $size) > $maxTotal) {
                throw new RuntimeException('Archive size or encryption limit exceeded.');
            }
            $entries[$name] = ['index' => $i, 'directory' => $directory, 'size' => $size, 'crc' => $stat['crc']];
        }
        foreach ($names as $name => $_) {
            $parts = explode('/', $name); array_pop($parts); $prefix = '';
            foreach ($parts as $part) {
                $prefix = $prefix === '' ? $part : $prefix.'/'.$part;
                if (isset($names[$prefix]) && !$names[$prefix]) { throw new RuntimeException('Conflicting archive paths.'); }
            }
        }
        return $entries;
    }

    public function open(string $path, bool $writable = false): ZipArchive
    {
        $size = is_file($path) ? filesize($path) : false;
        if ($size === false || $size > (int) config('yarm.archive_limits.compressed_bytes', 64 * 1024 * 1024)) {
            throw new RuntimeException('Archive input limit exceeded.');
        }
        $zip = new ZipArchive;
        if ($zip->open($path, $writable ? 0 : ZipArchive::RDONLY) !== true) { throw new RuntimeException('Invalid ZIP archive.'); }
        return $zip;
    }

    public function read(ZipArchive $zip, string $name, array $entry): string
    {
        $stream = $zip->getStream($name);
        if ($stream === false) { throw new RuntimeException('Unreadable archive member.'); }
        try {
            $bytes = stream_get_contents($stream, $entry['size'] + 1);
            if ($bytes === false || strlen($bytes) !== $entry['size'] || hash('crc32b', $bytes) !== sprintf('%08x', $entry['crc'])) {
                throw new RuntimeException('Archive member integrity mismatch.');
            }
            return $bytes;
        } finally { fclose($stream); }
    }
}
